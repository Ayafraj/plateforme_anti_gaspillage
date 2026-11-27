
<?php

use Symfony\Component\Dotenv\Dotenv;

require __DIR__ . '/vendor/autoload.php';

// Forcer l'environnement de test
$_SERVER['APP_ENV'] = 'test';
$_ENV['APP_ENV'] = 'test';

(new Dotenv())->bootEnv(__DIR__ . '/.env');

$kernel = new App\Kernel('test', true);
$kernel->boot();

try {
    // Connexion à la base de test
    $connection = $kernel->getContainer()
        ->get('doctrine')
        ->getConnection();

    echo "========================================\n";
    echo "       DIAGNOSTIC BASE DE TEST\n";
    echo "========================================\n\n";

    // 1. Informations sur la base
    echo "=== BASE DE DONNEES ===\n";

    echo "Nom de la base : ";
    echo $connection->getDatabase() . "\n";

    echo "Version serveur MariaDB / MySQL : ";
    echo $connection->fetchOne('SELECT VERSION()') . "\n";

    echo "Version DBAL : ";
    echo \Composer\InstalledVersions::getPrettyVersion('doctrine/dbal') . "\n";

    echo "Environnement : test\n\n";

    // 2. Liste des tables
    echo "=== TABLES PRESENTES ===\n";

    $schemaManager = $connection->createSchemaManager();
    $tables = $schemaManager->listTableNames();

    foreach ($tables as $table) {
        echo "- " . $table . "\n";
    }

    echo "\nNombre total de tables : " . count($tables) . "\n";

    // 3. Vérifier la table des migrations
    echo "\n=== STRUCTURE DE LA TABLE DES MIGRATIONS ===\n";

    $tableName = 'doctrine_migration_versions';

    if (!$schemaManager->tablesExist([$tableName])) {
        echo "ERREUR : la table $tableName n'existe pas.\n";
    } else {
        $columns = $schemaManager->listTableColumns($tableName);

        foreach ($columns as $column) {
            echo "\nColonne : " . $column->getName() . "\n";
            echo "Type : " . get_class($column->getType()) . "\n";
            echo "Longueur : " . ($column->getLength() ?? 'NULL') . "\n";
            echo "Nullable : " . ($column->getNotnull() ? 'NON' : 'OUI') . "\n";
            echo "Default : " . var_export($column->getDefault(), true) . "\n";
        }

        // 4. Afficher CREATE TABLE
        echo "\n=== CREATE TABLE ===\n";

        $createTable = $connection->fetchAssociative(
            "SHOW CREATE TABLE doctrine_migration_versions"
        );

        print_r($createTable);

        // 5. Afficher les migrations enregistrées
        echo "\n=== MIGRATIONS ENREGISTREES ===\n";

        $migrations = $connection->fetchAllAssociative(
            "SELECT * FROM doctrine_migration_versions"
        );

        if (empty($migrations)) {
            echo "Aucune migration enregistrée.\n";
        } else {
            print_r($migrations);
        }

        // 6. Compter les migrations
        echo "\n=== NOMBRE DE MIGRATIONS ===\n";

        $total = $connection->fetchOne(
            "SELECT COUNT(*) FROM doctrine_migration_versions"
        );

        echo "Total des migrations : " . $total . "\n";
    }

    echo "\n========================================\n";
    echo "       DIAGNOSTIC TERMINE\n";
    echo "========================================\n";

} catch (\Throwable $e) {
    echo "\n========================================\n";
    echo "       ERREUR DE DIAGNOSTIC\n";
    echo "========================================\n";

    echo "Message : " . $e->getMessage() . "\n";
    echo "Fichier : " . $e->getFile() . "\n";
    echo "Ligne : " . $e->getLine() . "\n";

} finally {
    $kernel->shutdown();
}
