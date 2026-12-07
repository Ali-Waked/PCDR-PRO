<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Services\RbacService;
use Illuminate\Database\Seeder;

/**
 * Functional website-management roles. These are role definitions only; no
 * staff accounts are created and no role is assigned to a real officeholder.
 * Institutional approval authority is deliberately absent.
 */
final class CmsRolesSeeder extends Seeder
{
    /** @return array<string, array{name: string, description: string, permissions: list<string>}> */
    private function definitions(): array
    {
        $view = [
            'news.view', 'projects.view',
            'pillars.view', 'media.view',
            'programs.view', 'publications.view', 'indicators.view',
            'map_layers.view', 'funding_opportunities.view',
            'volunteer_opportunities.view', 'volunteer_applications.view',
            'homepage.view', 'directory_partners.view',
        ];
        $editContent = [
            'news.create', 'news.update',
            'projects.create', 'projects.update',
            'pillars.create', 'pillars.update',
            'programs.create', 'programs.update', 'programs.reorder',
            'publications.create', 'publications.update',
            'indicators.create', 'indicators.update',
            'map_layers.create', 'map_layers.update',
            'funding_opportunities.create', 'funding_opportunities.update',
            'volunteer_opportunities.create', 'volunteer_opportunities.update',
            'volunteer_applications.update',
            'media.upload', 'media.update', 'homepage.update',
            'directory_partners.create', 'directory_partners.update',
        ];
        $publish = [
            'news.publish', 'news.unpublish',
            'projects.publish', 'projects.unpublish',
            'pillars.publish', 'pillars.unpublish',
            'programs.publish', 'programs.unpublish',
            'publications.publish', 'publications.unpublish',
            'indicators.publish', 'indicators.unpublish',
            'map_layers.publish', 'map_layers.unpublish',
            'funding_opportunities.publish', 'funding_opportunities.unpublish',
            'volunteer_opportunities.publish', 'volunteer_opportunities.unpublish',
            'directory_partners.publish', 'directory_partners.unpublish',
        ];
        $inquiries = [
            'inquiries.view', 'inquiries.view_all', 'inquiries.assign',
            'inquiries.update', 'inquiries.add_internal_note', 'inquiries.reply',
        ];
        $complaints = [
            'complaints.view_all', 'complaints.view_assigned', 'complaints.view_contact',
            'complaints.update', 'complaints.assign',
            'complaints.add_internal_note', 'complaints.resolve',
        ];
        $boardView = ['board.view'];
        $boardManage = ['board.create', 'board.update', 'board.delete', 'board.reorder', 'board.restore'];
        $board = array_merge($boardView, $boardManage, ['board.publish']);
        $templates = [
            'email_templates.view', 'email_templates.create',
            'email_templates.update', 'email_templates.delete',
        ];
        $access = [
            'users.view', 'users.create', 'users.update', 'users.assign_roles',
            'users.reset_password', 'roles.view', 'roles.create', 'roles.update',
            'permissions.view', 'audit_logs.view',
        ];

        return [
            'website_administrator' => [
                'name' => 'Website Administrator',
                'description' => 'Manages the public website CMS, its content, inquiries and authorized users.',
                'permissions' => array_values(array_unique(array_merge(
                    $view, $editContent, $publish, $inquiries, $complaints, $templates, $access, $board,
                    ['directory_partners.delete', 'media.delete', 'settings.view', 'settings.update',
                        'website_structure.view', 'website_structure.update',
                        'programs.delete', 'publications.delete', 'indicators.delete',
                        'map_layers.delete', 'funding_opportunities.delete',
                        'volunteer_opportunities.delete', 'volunteer_applications.delete'],
                ))),
            ],
            'content_editor' => [
                'name' => 'Content Editor',
                'description' => 'Creates and edits website content. Cannot publish or delete unless separately granted.',
                'permissions' => array_values(array_unique(array_merge($view, $editContent, $boardView, $boardManage))),
            ],
            'publisher_reviewer' => [
                'name' => 'Publisher / Content Reviewer (reserved)',
                'description' => 'Reserved for review and publishing only after formal institutional authority is established. No approval power is granted.',
                'permissions' => array_values(array_unique(array_merge($view, $boardView))),
            ],
            'contact_manager' => [
                'name' => 'Contact Manager',
                'description' => 'Views and manages all inquiries and replies using existing email templates.',
                'permissions' => array_values(array_unique(array_merge(
                    $inquiries, $complaints, ['email_templates.view'],
                ))),
            ],
            'contact_support' => [
                'name' => 'Contact Support',
                'description' => 'Views assigned inquiries and replies where authorized. No website or user management.',
                'permissions' => [
                    'inquiries.view', 'inquiries.view_assigned', 'inquiries.update',
                    'inquiries.add_internal_note', 'inquiries.reply', 'email_templates.view',
                ],
            ],
        ];
    }

    public function run(RbacService $rbac): void
    {
        foreach ($this->definitions() as $key => $definition) {
            $role = Role::query()->firstOrCreate(
                ['key' => $key],
                [
                    'name' => $definition['name'],
                    'description' => $definition['description'],
                    'is_system' => true,
                ],
            );

            $ids = Permission::query()
                ->whereIn('key', $definition['permissions'])
                ->where('is_retired', false)
                ->pluck('id')
                ->all();

            $role->permissions()->sync($ids);
        }

        $rbac->invalidate();
    }
}
