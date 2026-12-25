<?php

declare(strict_types=1);

namespace Modules\Identity\Domain;

/** Every ability of the platform. A role is a named set of these, editable from the admin area. */
enum Permission: string
{
    case ManagePets = 'pets.manage';
    case WriteCommunity = 'community.write';
    case SignMedical = 'medical.sign';
    case ViewAdmin = 'admin.view';
    case ManageUsers = 'users.manage';
    case ManageRoles = 'roles.manage';
    case ReviewDirectory = 'directory.review';
    case ManageReference = 'reference.manage';
    case ManageContent = 'content.manage';
    case ModerateCommunity = 'community.moderate';
    case MonitorEmergency = 'emergency.monitor';
    case ViewAudit = 'audit.view';
    case ManageBilling = 'billing.manage';
    case ManageMessaging = 'messaging.manage';
    case ManagePlatform = 'platform.manage';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
