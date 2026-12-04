<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['Email' => 'admin@ict.local'],
            [
                'Username' => 'admin',
                'Password' => 'password',
                'Role' => 'Admin',
                'Status' => 'Active',
            ]
        );
        $staff1 = User::query()->updateOrCreate(
            ['Email' => 'staff1@ict.local'],
            [
                'Username' => 'staff1',
                'Password' => 'password',
                'Role' => 'Staff',
                'Status' => 'Active',
            ]
        );
        $staff2 = User::query()->updateOrCreate(
            ['Email' => 'staff2@ict.local'],
            [
                'Username' => 'staff2',
                'Password' => 'password',
                'Role' => 'Staff',
                'Status' => 'Active',
            ]
        );

        Task::query()
            ->where('Task_Description', 'Prepare workstation refresh checklist.')
            ->where('User_ID', $staff1->getKey())
            ->delete();

        Document::query()
            ->whereIn('Title', [
                'Workstation Refresh',
                'Returned Equipment Request',
                'External Vendor Service Request',
            ])
            ->delete();

        $documents = [
            [
                'Title' => 'Quarterly ICT Service Advisory',
                'Types' => 'Internal Memo (Informational)',
                'Description' => 'A sample informational memo for the quarterly ICT service update.',
                'Status' => 'Approved',
                'Uploaded_By' => $staff1->getKey(),
                'Approved_By' => $admin->getKey(),
            ],
        ];

        $createdDocuments = [];
        foreach ($documents as $attributes) {
            $document = Document::query()->updateOrCreate(
                ['Title' => $attributes['Title']],
                $attributes
            );
            $createdDocuments[$document->Title] = $document;
        }

        Task::query()->updateOrCreate(
            ['Task_Description' => 'Review the approved ICT service advisory.', 'User_ID' => $staff2->getKey()],
            ['Status' => 'Completed']
        );

        ActivityLog::query()->firstOrCreate(
            ['User_ID' => $admin->getKey(), 'Action' => 'Seed'],
            ['Description' => 'Seeded the baseline Admin, Staff, document, and task records.']
        );
    }
}
