<?php

namespace Database\Seeders;

use App\Models\Specialist;
use Illuminate\Database\Seeder;

class SpecialistSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Team Leaders (4 total)
        $teamLeaders = [
            [
                'name' => 'Red Team Leader',
                'specialization' => 'team_leader',
                'tier' => 1,
                'junior_actions' => ['navigate', 'sonar', 'dive', 'sea_turtle', 'research'],
                'senior_actions' => ['navigate', 'sonar', 'dive', 'sea_turtle', 'research'],
                'junior_benefits' => [],
                'senior_benefits' => [],
                'image_path' => 'team-leader-red.jpg',
                'is_team_leader' => true,
            ],
            [
                'name' => 'Blue Team Leader',
                'specialization' => 'team_leader',
                'tier' => 1,
                'junior_actions' => ['navigate', 'sonar', 'dive', 'sea_turtle', 'research'],
                'senior_actions' => ['navigate', 'sonar', 'dive', 'sea_turtle', 'research'],
                'junior_benefits' => [],
                'senior_benefits' => [],
                'image_path' => 'team-leader-blue.jpg',
                'is_team_leader' => true,
            ],
            [
                'name' => 'Yellow Team Leader',
                'specialization' => 'team_leader',
                'tier' => 1,
                'junior_actions' => ['navigate', 'sonar', 'dive', 'sea_turtle', 'research'],
                'senior_actions' => ['navigate', 'sonar', 'dive', 'sea_turtle', 'research'],
                'junior_benefits' => [],
                'senior_benefits' => [],
                'image_path' => 'team-leader-yellow.jpg',
                'is_team_leader' => true,
            ],
            [
                'name' => 'Purple Team Leader',
                'specialization' => 'team_leader',
                'tier' => 1,
                'junior_actions' => ['navigate', 'sonar', 'dive', 'sea_turtle', 'research'],
                'senior_actions' => ['navigate', 'sonar', 'dive', 'sea_turtle', 'research'],
                'junior_benefits' => [],
                'senior_benefits' => [],
                'image_path' => 'team-leader-purple.jpg',
                'is_team_leader' => true,
            ],
        ];

        // Regular Specialists (sample data from image analysis)
        $specialists = [
            // Tier 1 Specialists
            [
                'name' => 'Navigator',
                'specialization' => 'navigator',
                'tier' => 1,
                'junior_actions' => ['navigate'],
                'senior_actions' => ['navigate'],
                'junior_benefits' => ['coordination' => 1],
                'senior_benefits' => ['coordination' => 1],
                'image_path' => 'specialist-1-1-front.jpg',
                'is_team_leader' => false,
            ],
            [
                'name' => 'Sonar Operator',
                'specialization' => 'sonar_operator',
                'tier' => 1,
                'junior_actions' => ['sonar'],
                'senior_actions' => ['sonar'],
                'junior_benefits' => ['ingenuity' => 1],
                'senior_benefits' => ['ingenuity' => 1],
                'image_path' => 'specialist-1-2-front.jpg',
                'is_team_leader' => false,
            ],
            [
                'name' => 'Marine Biologist',
                'specialization' => 'marine_biologist',
                'tier' => 1,
                'junior_actions' => ['research'],
                'senior_actions' => ['research'],
                'junior_benefits' => ['research' => 2],
                'senior_benefits' => ['research' => 3],
                'image_path' => 'specialist-1-3-front.jpg',
                'is_team_leader' => false,
            ],

            // Tier 2 Specialists
            [
                'name' => 'Dive Master',
                'specialization' => 'dive_master',
                'tier' => 2,
                'junior_actions' => ['dive'],
                'senior_actions' => ['dive'],
                'junior_benefits' => ['inspiration' => 1],
                'senior_benefits' => ['inspiration' => 1, 'research' => 1],
                'image_path' => 'specialist-2-1-front.jpg',
                'is_team_leader' => false,
            ],
            [
                'name' => 'Conservation Expert',
                'specialization' => 'conservation_expert',
                'tier' => 2,
                'junior_actions' => ['sea_turtle'],
                'senior_actions' => ['sea_turtle'],
                'junior_benefits' => ['impact_points' => 1],
                'senior_benefits' => ['impact_points' => 2],
                'image_path' => 'specialist-2-2-front.jpg',
                'is_team_leader' => false,
            ],
            [
                'name' => 'Research Coordinator',
                'specialization' => 'research_coordinator',
                'tier' => 2,
                'junior_actions' => ['research'],
                'senior_actions' => ['research'],
                'junior_benefits' => ['coordination' => 1],
                'senior_benefits' => ['coordination' => 1, 'research' => 2],
                'image_path' => 'specialist-2-3-front.jpg',
                'is_team_leader' => false,
            ],

            // More Tier 1 Specialists (to ensure we have enough)
            [
                'name' => 'Engineer',
                'specialization' => 'engineer',
                'tier' => 1,
                'junior_actions' => ['navigate'],
                'senior_actions' => ['navigate'],
                'junior_benefits' => ['ingenuity' => 1],
                'senior_benefits' => ['ingenuity' => 1],
                'image_path' => 'specialist-1-4-front.jpg',
                'is_team_leader' => false,
            ],
            [
                'name' => 'Photographer',
                'specialization' => 'photographer',
                'tier' => 1,
                'junior_actions' => ['dive'],
                'senior_actions' => ['dive'],
                'junior_benefits' => ['inspiration' => 1],
                'senior_benefits' => ['inspiration' => 1],
                'image_path' => 'specialist-1-5-front.jpg',
                'is_team_leader' => false,
            ],

            // Tier 3 Specialist (sample)
            [
                'name' => 'Advanced Navigator',
                'specialization' => 'advanced_navigator',
                'tier' => 3,
                'junior_actions' => ['navigate', 'sonar'],
                'senior_actions' => ['navigate/sonar'],
                'junior_benefits' => ['coordination' => 1, 'ingenuity' => 1],
                'senior_benefits' => ['coordination' => 2, 'ingenuity' => 1],
                'image_path' => 'specialist-3-1-front.jpg',
                'is_team_leader' => false,
            ],

            // Tier 5 Specialist (sample)
            [
                'name' => 'Master Explorer',
                'specialization' => 'master_explorer',
                'tier' => 5,
                'junior_actions' => ['navigate', 'dive', 'research'],
                'senior_actions' => ['navigate/dive', 'research'],
                'junior_benefits' => ['coordination' => 1, 'inspiration' => 1, 'research' => 2],
                'senior_benefits' => ['coordination' => 2, 'inspiration' => 2, 'research' => 3],
                'image_path' => 'specialist-5-1-front.jpg',
                'is_team_leader' => false,
            ],
        ];

        // Create team leaders
        foreach ($teamLeaders as $teamLeader) {
            Specialist::create($teamLeader);
        }

        // Create regular specialists
        foreach ($specialists as $specialist) {
            Specialist::create($specialist);
        }
    }
}
