<?php

declare(strict_types=1);

return [
    'errors.internal' => 'An internal server error occurred.',
    'errors.not_found' => 'The requested resource was not found.',
    'errors.method_not_allowed' => 'The HTTP method is not allowed for this route.',
    'errors.unauthorized' => 'Authentication is required to access this resource.',
    'errors.forbidden' => 'You do not have permission to perform this action.',
    'errors.validation' => 'The submitted data is invalid.',
    'errors.too_many_requests' => 'Too many requests. Please try again later.',
    'errors.csrf_invalid' => 'Invalid or expired security token.',
    'errors.container.not_found' => 'Service :name was not found in the container.',
    'errors.container.circular' => 'Circular dependency detected while resolving :name.',
    'errors.container.unresolvable' => 'Unable to resolve dependency :name.',
    'errors.file.outside_root' => 'File access outside allowed root is forbidden.',
    'errors.file.not_found' => 'Requested file was not found.',
    'errors.config.invalid' => 'Invalid configuration value.',
    'errors.database.query' => 'A database query error occurred.',
    'errors.database.optimistic_lock' => 'Record was modified by another process.',
    'errors.entity.mass_assignment' => 'Field :field is not fillable.',
    'errors.extension.invalid' => 'Extension manifest or structure is invalid.',
    'errors.extension.dependency' => 'Extension dependency requirements are not met.',
    'errors.extension.dependent_attached' => 'Extension cannot be detached or removed while dependent extensions are attached.',
    'errors.extension.integrity' => 'Extension package integrity verification failed.',
    'errors.component.invalid' => 'Theme or extension component definition is invalid.',
    'errors.component.not_found' => 'Requested component was not found in the registry.',
    'errors.upload.invalid' => 'Uploaded file type or format is not allowed.',
    'errors.upload.too_large' => 'Uploaded file exceeds the maximum allowed size.',
    'errors.security.ssrf_blocked' => 'Outbound request blocked by security policy.',
    'errors.security.open_redirect' => 'External redirect blocked by security policy.',
    'errors.user.not_found' => 'User was not found.',
];
