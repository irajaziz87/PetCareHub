<?php
/* =====================================================================
   storage.php — the "database layer" of PetCare Hub
   ---------------------------------------------------------------------
   Instead of MySQL we keep each table in a JSON file inside /data:

       data/users.json            -> table users
       data/clinics.json          -> table clinics
       data/pets.json             -> table pets
       data/appointments.json     -> table appointments
       data/medical_records.json  -> table medical_records
       data/notifications.json    -> table notifications

   Each file holds an array of rows (associative arrays).
   Pages NEVER open the JSON files directly; they only call the
   functions below. To move to MySQL later, rewrite only this file
   (for example db_find() becomes "SELECT * FROM table WHERE id = ?").

   File locking (flock) stops two visitors from writing the same file
   at the same moment and corrupting it.
   ===================================================================== */

/** Returns the full path of a table's JSON file. */
function data_file(string $table): string
{
    // File path validation: only lowercase letters and "_" are allowed,
    // so a value like "../../secret" can never be used as a table name.
    if (!preg_match('/^[a-z_]+$/', $table)) {
        exit('Invalid table name.');
    }
    return DATA_PATH . $table . '.json';
}

/** Reads every row of a table (shared lock = others may read at the same time). */
function db_all(string $table): array
{
    $file = data_file($table);
    if (!file_exists($file)) {
        return [];
    }
    $handle = fopen($file, 'r');
    flock($handle, LOCK_SH);
    $json = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);

    $rows = json_decode($json, true);
    return is_array($rows) ? $rows : [];
}

/** Finds one row by its id field, e.g. db_find('pets', 'pet_id', 5). Returns null if not found. */
function db_find(string $table, string $idField, $id): ?array
{
    foreach (db_all($table) as $row) {
        if ((string) ($row[$idField] ?? '') === (string) $id) {
            return $row;
        }
    }
    return null;
}

/**
 * Returns rows where every given field matches, like SQL "WHERE a = ? AND b = ?".
 * Example: db_where('pets', ['owner_id' => 3])
 */
function db_where(string $table, array $conditions): array
{
    $result = [];
    foreach (db_all($table) as $row) {
        $match = true;
        foreach ($conditions as $field => $value) {
            if ((string) ($row[$field] ?? '') !== (string) $value) {
                $match = false;
                break;
            }
        }
        if ($match) {
            $result[] = $row;
        }
    }
    return $result;
}

/* ---------------------------------------------------------------------
   Writing data
   db_lock()   opens a table with an EXCLUSIVE lock and returns its rows.
   db_commit() saves the changed rows and releases the lock.
   db_release() releases the lock without saving (e.g. after an error).
   Use lock -> check -> commit when a rule must be checked again right
   before saving (e.g. "is this slot still free?" in appointment booking).
   --------------------------------------------------------------------- */
function db_lock(string $table): array
{
    $handle = fopen(data_file($table), 'c+'); // c+ = open for read/write, create if missing
    flock($handle, LOCK_EX);
    $rows = json_decode(stream_get_contents($handle), true);
    return [$handle, is_array($rows) ? $rows : []];
}

function db_commit($handle, array $rows): void
{
    $json = json_encode(array_values($rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, $json);
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
}

function db_release($handle): void
{
    flock($handle, LOCK_UN);
    fclose($handle);
}

/** Works out the next id (like AUTO_INCREMENT). */
function db_next_id(array $rows, string $idField): int
{
    $max = 0;
    foreach ($rows as $row) {
        $max = max($max, (int) ($row[$idField] ?? 0));
    }
    return $max + 1;
}

/** Adds a new row and returns its new id. */
function db_insert(string $table, string $idField, array $row): int
{
    [$handle, $rows] = db_lock($table);
    $id = db_next_id($rows, $idField);
    $rows[] = [$idField => $id] + $row; // put the id as the first field
    db_commit($handle, $rows);
    return $id;
}

/** Changes some fields of one row. Returns true if the row was found. */
function db_update(string $table, string $idField, $id, array $changes): bool
{
    [$handle, $rows] = db_lock($table);
    $found = false;
    foreach ($rows as $i => $row) {
        if ((string) ($row[$idField] ?? '') === (string) $id) {
            $rows[$i] = array_merge($row, $changes);
            $found = true;
            break;
        }
    }
    db_commit($handle, $rows);
    return $found;
}

/** Replaces the whole table (used by the demo-data script). */
function db_save_all(string $table, array $rows): void
{
    [$handle] = db_lock($table);
    db_commit($handle, $rows);
}

/*
   Note: there is deliberately NO delete function.
   - Medical records must never be deleted (BR-06).
   - Pets and vets are "soft deleted" (status changed) so that old
     appointments and medical history still make sense.
*/
