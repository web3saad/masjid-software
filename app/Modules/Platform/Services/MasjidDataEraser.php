<?php

namespace App\Modules\Platform\Services;

use App\Models\User;
use App\Modules\Platform\Models\Masjid;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Permanently erases one masjid's records, as promised in the Terms and Privacy Policy
 * once its plan has been over for the retention period.
 *
 * Erased: every row in every table with a masjid_id (found from the live schema, so new
 * tables are covered without changes here), the rows that hang off its users and funds
 * without a masjid_id of their own, and its uploaded files.
 *
 * Kept: the masjids row itself (name and contact, marked data_deleted_at) and its
 * subscription payments and orders — billing records the operator must keep by law.
 */
final class MasjidDataEraser
{
    /** Billing records: kept, but unlinked from the masjid's (erased) users. */
    private const KEPT = ['subscription_payments', 'subscription_orders'];

    /**
     * @return array<string, int> rows erased per table (plus 'files on disk')
     */
    public function erase(Masjid $masjid): array
    {
        $id = $masjid->id;
        $counts = [];

        $files = DB::table('files')->where('masjid_id', $id)->get(['disk', 'path']);

        DB::transaction(function () use ($id, $masjid, &$counts) {
            $userIds = DB::table('users')->where('masjid_id', $id)->pluck('id');
            $emails = DB::table('users')->where('masjid_id', $id)->whereNotNull('email')->pluck('email');
            $fundIds = DB::table('funds')->where('masjid_id', $id)->pluck('id');
            $userType = (new User)->getMorphClass();

            DB::table('subscription_orders')->whereIn('user_id', $userIds)->update(['user_id' => null]);
            DB::table('subscription_payments')->whereIn('recorded_by', $userIds)->update(['recorded_by' => null]);

            $counts['notifications'] = DB::table('notifications')->where('notifiable_type', $userType)->whereIn('notifiable_id', $userIds)->delete();
            $counts['user_roles'] = DB::table(config('permission.table_names.model_has_roles'))->where('model_type', $userType)->whereIn('model_id', $userIds)->delete();
            $counts['user_permissions'] = DB::table(config('permission.table_names.model_has_permissions'))->where('model_type', $userType)->whereIn('model_id', $userIds)->delete();
            $counts['sessions'] = DB::table(config('session.table', 'user_sessions'))->whereIn('user_id', $userIds)->delete();
            $counts['password_reset_tokens'] = DB::table('password_reset_tokens')->whereIn('email', $emails)->delete();
            $counts['fund_expense_categories'] = DB::table('fund_expense_categories')->whereIn('fund_id', $fundIds)->delete();

            // The masjid's own tables reference each other in every direction; all of their
            // rows go together, so the order does not matter while constraints are off.
            Schema::disableForeignKeyConstraints();

            try {
                foreach ($this->tenantTables() as $table) {
                    $counts[$table] = DB::table($table)->where('masjid_id', $id)->delete();
                }
            } finally {
                Schema::enableForeignKeyConstraints();
            }

            $masjid->forceFill(['data_deleted_at' => now()])->save();
        });

        // Files go only after the database rows are gone for good.
        $deleted = 0;

        foreach ($files as $file) {
            try {
                Storage::disk($file->disk)->delete($file->path) && $deleted++;
            } catch (Throwable $e) {
                Log::warning('Could not delete an erased masjid\'s file', ['masjid' => $id, 'path' => $file->path, 'error' => $e->getMessage()]);
            }
        }

        $counts['files on disk'] = $deleted;

        return array_filter($counts);
    }

    /** @return list<string> every table with a masjid_id column, except the billing records */
    private function tenantTables(): array
    {
        return collect(Schema::getTables())
            ->pluck('name')
            ->reject(fn (string $table) => in_array($table, self::KEPT, true) || $table === 'masjids')
            ->filter(fn (string $table) => Schema::hasColumn($table, 'masjid_id'))
            ->values()
            ->all();
    }
}
