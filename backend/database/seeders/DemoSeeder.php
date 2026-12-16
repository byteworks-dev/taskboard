<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $mia = User::firstOrCreate(
            ['email' => 'mia@example.com'],
            ['name' => 'Mia Berger', 'password' => 'demo1234']
        );
        $jonas = User::firstOrCreate(
            ['email' => 'jonas@example.com'],
            ['name' => 'Jonas Weber', 'password' => 'demo1234']
        );

        $project = Project::create([
            'name' => 'Website-Relaunch',
            'description' => 'Neuer Auftritt für den Kunden: Design, Umsetzung und Launch bis Ende des Quartals.',
            'owner_id' => $mia->id,
        ]);
        $project->members()->attach($mia->id, ['role' => 'owner']);
        $project->members()->attach($jonas->id, ['role' => 'member']);

        $tasks = [
            ['Wireframes für die Startseite', 'done', 'medium', -6, $mia],
            ['Farbkonzept abstimmen', 'done', 'low', -4, $jonas],
            ['Kontaktformular bauen', 'in_progress', 'high', 2, $jonas],
            ['Texte vom Kunden einholen', 'in_progress', 'medium', -1, $mia],
            ['Bildauswahl und Lizenzen klären', 'todo', 'low', 9, null],
            ['Responsives Layout testen', 'todo', 'high', 5, $jonas],
            ['Datenschutzerklärung prüfen', 'todo', 'medium', 7, $mia],
            ['Hosting einrichten', 'todo', 'medium', null, null],
        ];

        $positions = [];
        foreach ($tasks as [$title, $status, $priority, $days, $assignee]) {
            $positions[$status] = $positions[$status] ?? 0;

            Task::create([
                'project_id' => $project->id,
                'title' => $title,
                'status' => $status,
                'priority' => $priority,
                'due_date' => $days === null ? null : now()->addDays($days),
                'assignee_id' => $assignee?->id,
                'position' => $positions[$status]++,
            ]);
        }

        $first = $project->tasks()->where('title', 'Kontaktformular bauen')->first();
        $first->comments()->create([
            'user_id' => $mia->id,
            'body' => 'Bitte auch ein Feld für die Telefonnummer einplanen.',
        ]);
        $first->comments()->create([
            'user_id' => $jonas->id,
            'body' => 'Ist drin. Die Validierung folgt morgen.',
        ]);
    }
}
