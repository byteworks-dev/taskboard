<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoProjectsSeeder extends Seeder
{
    public function run(): void
    {
        $mia = User::where('email', 'mia@example.com')->firstOrFail();
        $jonas = User::where('email', 'jonas@example.com')->firstOrFail();

        $projects = [
            [
                'name' => 'Kundenportal als App',
                'description' => 'Mobile Version des Portals für iOS und Android, erste Version bis zum Sommer.',
                'members' => [$jonas],
                'tasks' => [
                    ['Technologie festlegen', 'done', 'high'],
                    ['Login und Registrierung', 'in_progress', 'high'],
                    ['Push-Benachrichtigungen planen', 'todo', 'medium'],
                    ['Store-Listing vorbereiten', 'todo', 'low'],
                    ['Beta-Tester gewinnen', 'todo', 'medium'],
                ],
            ],
            [
                'name' => 'Interne Wissensdatenbank',
                'description' => 'Anleitungen und Prozesse an einem Ort sammeln.',
                'members' => [],
                'tasks' => [
                    ['Struktur und Kategorien festlegen', 'in_progress', 'medium'],
                    ['Erste zehn Artikel schreiben', 'todo', 'medium'],
                    ['Suchfunktion testen', 'todo', 'low'],
                ],
            ],
            [
                'name' => 'Marketingkampagne Q1',
                'description' => 'Newsletter, Social Media und Landingpage für die Frühjahrsaktion.',
                'members' => [$jonas],
                'tasks' => [
                    ['Zielgruppe definieren', 'done', 'high'],
                    ['Newsletter-Vorlage gestalten', 'done', 'medium'],
                    ['Landingpage-Texte schreiben', 'in_progress', 'high'],
                    ['Budget freigeben lassen', 'todo', 'high'],
                ],
            ],
        ];

        foreach ($projects as $data) {
            $project = Project::create([
                'name' => $data['name'],
                'description' => $data['description'],
                'owner_id' => $mia->id,
            ]);

            $project->members()->attach($mia->id, ['role' => 'owner']);
            foreach ($data['members'] as $member) {
                $project->members()->attach($member->id, ['role' => 'member']);
            }

            $positions = [];
            foreach ($data['tasks'] as [$title, $status, $priority]) {
                $positions[$status] = $positions[$status] ?? 0;

                Task::create([
                    'project_id' => $project->id,
                    'title' => $title,
                    'status' => $status,
                    'priority' => $priority,
                    'position' => $positions[$status]++,
                ]);
            }
        }
    }
}
