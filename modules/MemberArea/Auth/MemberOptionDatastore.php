<?php

/**
 * Connects the member settings form to its existing WordPress options.
 *
 * @package Lemur
 */

declare(strict_types=1);

namespace Lemur\MemberArea\Auth;

use Carbon_Fields\Datastore\Datastore;
use Carbon_Fields\Field\Field;

final class MemberOptionDatastore extends Datastore
{
    public function init(): void
    {
    }

    public function load(Field $field): string
    {
        return match ($field->get_base_name()) {
            BackupAuth::OPTION_AUTH_MODE => BackupAuth::getAuthMode(),
            SessionManager::OPTION_SESSION_DAYS => (string) SessionManager::getSessionLifetimeDays(),
        };
    }

    public function save(Field $field): void
    {
        match ($field->get_base_name()) {
            BackupAuth::OPTION_AUTH_MODE => BackupAuth::setAuthMode(BackupAuth::sanitizeAuthMode($field->get_value())),
            SessionManager::OPTION_SESSION_DAYS => SessionManager::setSessionLifetimeDays(SessionManager::sanitizeSessionDays($field->get_value())),
        };
    }

    public function delete(Field $field): void
    {
        // Carbon clears fields before saving. Keep the current option until its replacement is written.
    }
}
