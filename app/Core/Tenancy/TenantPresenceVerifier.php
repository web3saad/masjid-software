<?php

namespace App\Core\Tenancy;

use Illuminate\Validation\DatabasePresenceVerifier;

/**
 * Makes every "exists" and "unique" validation rule look only at the current masjid's
 * rows, so a form can never accept another masjid's record id, and codes need only be
 * unique within one masjid. Usernames and emails (users) stay unique platform-wide,
 * because people sign in with them.
 */
class TenantPresenceVerifier extends DatabasePresenceVerifier
{
    protected function table($table)
    {
        $query = parent::table($table);
        $name = str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;

        if (($id = tenant_id()) !== null && in_array($name, TenantTables::SCOPED, true)) {
            $query->where('masjid_id', $id);
        }

        return $query;
    }
}
