<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\File;
use App\Observers\ModelDeletionObserver;

class ModelObserverServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Automatically register deletion observer for all models
        $this->registerDeletionObserverForAllModels();
    }

    /**
     * Register deletion observer for all models in app/Models directory
     */
    protected function registerDeletionObserverForAllModels(): void
    {
        $modelsPath = app_path('Models');
        
        if (!File::exists($modelsPath)) {
            return;
        }

        $modelFiles = File::allFiles($modelsPath);

        foreach ($modelFiles as $file) {
            $modelClass = 'App\\Models\\' . $file->getFilenameWithoutExtension();

            // Check if class exists and is a valid Eloquent model
            if (class_exists($modelClass)) {
                try {
                    $reflection = new \ReflectionClass($modelClass);
                    
                    // Only register for concrete classes (not abstract)
                    if (!$reflection->isAbstract() && $reflection->isSubclassOf(\Illuminate\Database\Eloquent\Model::class)) {
                        $modelClass::observe(ModelDeletionObserver::class);
                    }
                } catch (\Exception $e) {
                    // Skip if there's any error
                    continue;
                }
            }
        }
    }
}
