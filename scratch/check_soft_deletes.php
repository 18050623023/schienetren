<?php

$migrations = array_merge(
    glob('database/migrations/tenant/*.php'),
    glob('database/migrations/*.php')
);

$modelsDir = 'app/Models/Tenant';
$filamentDir = 'app/Filament/Tenant/Resources';

$tablesWithSoftDeletes = [];

foreach ($migrations as $migration) {
    $content = file_get_contents($migration);
    if (strpos($content, 'softDeletes') !== false) {
        if (preg_match('/Schema::create\(\'([^\']+)\'/', $content, $matches)) {
            $tablesWithSoftDeletes[] = $matches[1];
        } elseif (preg_match('/Schema::table\(\'([^\']+)\'/', $content, $matches)) {
            $tablesWithSoftDeletes[] = $matches[1];
        }
    }
}

// Convert table names to Model names
function tableToModel($table) {
    $table = str_replace('_', ' ', $table);
    $table = ucwords($table);
    $table = str_replace(' ', '', $table);
    // Simple basic singularization (very naive)
    if (substr($table, -3) === 'ies') {
        return substr($table, 0, -3) . 'y';
    } elseif (substr($table, -1) === 's') {
        return substr($table, 0, -1);
    }
    return $table;
}

$results = [];

foreach (array_unique($tablesWithSoftDeletes) as $table) {
    $modelName = tableToModel($table);
    if ($modelName === 'Branche') $modelName = 'Branch';
    if ($modelName === 'Taxe') $modelName = 'Tax';
    if ($modelName === 'Statu') $modelName = 'Status';
    if ($modelName === 'StockOpname') $modelName = 'StockOpname'; 
    if ($table === 'stock_opnames') $modelName = 'StockOpname';
    if ($table === 'compensation_packages') $modelName = 'CompensationPackage';
    if ($table === 'employee_assignments') $modelName = 'EmployeeAssignment';

    $modelFile = $modelsDir . '/' . $modelName . '.php';
    $hasSoftDeletesModel = false;
    
    if (file_exists($modelFile)) {
        $content = file_get_contents($modelFile);
        $hasSoftDeletesModel = strpos($content, 'SoftDeletes') !== false;
    } else {
        // Try central Models dir
        $modelFileCentral = 'app/Models/' . $modelName . '.php';
        if (file_exists($modelFileCentral)) {
            $modelFile = $modelFileCentral;
            $content = file_get_contents($modelFileCentral);
            $hasSoftDeletesModel = strpos($content, 'SoftDeletes') !== false;
        } else {
            $modelFile = null;
        }
    }
    
    // Check Filament Resource
    $resourceName = $modelName . 'Resource';
    $hasTrashedFilter = false;
    $hasRestoreAction = false;
    $hasForceDeleteAction = false;
    $hasTrashedMacro = false;
    
    // Search for the resource file recursively
    $resourceFile = null;
    $cmd = 'dir /s /b ' . escapeshellarg('app\Filament\Tenant\Resources\\' . $resourceName . '.php');
    exec($cmd, $output);
    if (!empty($output)) {
        $resourceFile = $output[0];
    }
    
    if ($resourceFile && file_exists($resourceFile)) {
        $content = file_get_contents($resourceFile);
        $hasTrashedFilter = strpos($content, 'TrashedFilter::make()') !== false;
        $hasTrashedMacro = strpos($content, 'withTrashed()') !== false || strpos($content, 'withoutTrashed()') !== false || strpos($content, 'onlyTrashed()') !== false;
        
        $resourceDir = dirname($resourceFile);
        $pagesDir = $resourceDir . DIRECTORY_SEPARATOR . 'Pages';
        $editPages = glob($pagesDir . DIRECTORY_SEPARATOR . 'Edit*.php');
        if (!empty($editPages)) {
             $editContent = file_get_contents($editPages[0]);
             $hasRestoreAction = strpos($editContent, 'RestoreAction::make()') !== false;
             $hasForceDeleteAction = strpos($editContent, 'ForceDeleteAction::make()') !== false;
        }
    }

    $results[] = [
        'table' => $table,
        'model' => $modelName,
        'model_file_found' => (bool)$modelFile,
        'model_soft_deletes' => $hasSoftDeletesModel,
        'resource_file_found' => (bool)$resourceFile,
        'filament_trashed_filter' => $hasTrashedFilter,
        'filament_restore_action' => $hasRestoreAction,
        'filament_force_delete' => $hasForceDeleteAction,
    ];
}

echo json_encode($results, JSON_PRETTY_PRINT);
