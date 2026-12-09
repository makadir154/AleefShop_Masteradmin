<?php

declare(strict_types=1);

/**
 * Build a schema-only CI bootstrap from the repository database snapshot.
 *
 * Business/customer/order rows are deliberately removed. Only the migration
 * history INSERT is retained so Laravel applies migrations newer than the
 * committed schema snapshot instead of replaying historical migrations that
 * assume core tables already exist.
 */

if ($argc !== 3) {
    fwrite(STDERR, "Usage: php scripts/build_ci_schema_only_sql.php <source.sql> <output.sql>\n");
    exit(2);
}

[$script, $sourcePath, $outputPath] = $argv;

if (! is_file($sourcePath) || ! is_readable($sourcePath)) {
    fwrite(STDERR, "Schema snapshot is missing or unreadable: {$sourcePath}\n");
    exit(2);
}

$input = fopen($sourcePath, 'rb');
$output = fopen($outputPath, 'wb');

if ($input === false || $output === false) {
    fwrite(STDERR, "Unable to open schema snapshot input/output.\n");
    exit(2);
}

$insideInsert = false;
$keepInsert = false;
$quote = null;
$escaped = false;
$insertStatements = 0;
$retainedMigrationStatements = 0;
$createdTables = 0;

while (($line = fgets($input)) !== false) {
    if (! $insideInsert && preg_match('/^\s*(?:INSERT|REPLACE)\s+INTO\s+`([^`]+)`/i', $line, $matches)) {
        $insideInsert = true;
        $keepInsert = strtolower($matches[1]) === 'migrations';
        $quote = null;
        $escaped = false;
        $insertStatements++;

        if ($keepInsert) {
            $retainedMigrationStatements++;
        }
    }

    if (! $insideInsert && preg_match('/^\s*CREATE\s+TABLE\s+`/i', $line)) {
        $createdTables++;
    }

    if (! $insideInsert || $keepInsert) {
        fwrite($output, $line);
    }

    if ($insideInsert) {
        $terminated = false;
        $length = strlen($line);

        for ($i = 0; $i < $length; $i++) {
            $character = $line[$i];

            if ($quote !== null) {
                if ($escaped) {
                    $escaped = false;
                    continue;
                }

                if ($character === '\\') {
                    $escaped = true;
                    continue;
                }

                if ($character === $quote) {
                    if (($line[$i + 1] ?? null) === $quote) {
                        $i++;
                    } else {
                        $quote = null;
                    }
                }

                continue;
            }

            if ($character === "'" || $character === '"' || $character === '`') {
                $quote = $character;
                continue;
            }

            if ($character === ';') {
                $terminated = true;
                $suffix = substr($line, $i + 1);
                if (trim($suffix) !== '') {
                    fclose($input);
                    fclose($output);
                    @unlink($outputPath);
                    fwrite(STDERR, "Unexpected SQL after an INSERT terminator; refusing an unsafe schema-only transform.\n");
                    exit(1);
                }
                break;
            }
        }

        if ($terminated) {
            $insideInsert = false;
            $keepInsert = false;
            $quote = null;
            $escaped = false;
        }
    }
}

fclose($input);
fclose($output);

if ($insideInsert) {
    @unlink($outputPath);
    fwrite(STDERR, "The SQL snapshot ended inside an INSERT statement.\n");
    exit(1);
}

if ($createdTables < 200 || $retainedMigrationStatements !== 1) {
    @unlink($outputPath);
    fwrite(STDERR, "Unexpected snapshot shape: {$createdTables} tables, {$retainedMigrationStatements} migration history statements.\n");
    exit(1);
}

printf(
    "Schema-only baseline created: %d tables; removed %d application data INSERT statements; retained %d migration history statement(s).\n",
    $createdTables,
    $insertStatements - $retainedMigrationStatements,
    $retainedMigrationStatements
);
