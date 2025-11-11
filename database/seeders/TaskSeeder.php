<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Task;
use Database\Factories\TaskFactory;

class TaskSeeder extends Seeder
{
    public function run()
    {
        TaskFactory::new()->count(10)->create();
    }
}
