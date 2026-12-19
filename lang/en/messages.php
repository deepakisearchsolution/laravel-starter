<?php

return [
    'common' => [
        'success' => 'Your request was completed successfully.',
        'error' => 'We were unable to complete your request. Please try again.',
        'data_fetched' => 'Data retrieved successfully.',
        'api_running' => 'The API service is operational.',
        'not_found' => 'The requested record could not be found.',
        'validation_failed' => 'The submitted data is invalid. Please review the highlighted fields and try again.',
        'export_queued' => 'Export has been queued. You will receive the download link shortly.',
        'health_ok' => 'All systems are operating normally.',
        'health_degraded' => 'One or more system components are experiencing issues.',
        'too_many_requests' => 'Too many requests have been made. Please wait a moment before trying again.',
        'server_error' => 'An unexpected error occurred on our end. Please try again later.',
        'forbidden' => 'You do not have permission to perform this action.',
    ],

    'validation' => [
        'required' => 'The :attribute field is required.',
        'string' => 'The :attribute must be valid text.',
        'email' => 'Please enter a valid email address for :attribute.',
        'unique' => 'This :attribute is already in use. Please choose another.',
        'confirmed' => 'The :attribute confirmation does not match.',
        'min_string' => 'The :attribute must contain at least :min characters.',
        'max_string' => 'The :attribute must not exceed :max characters.',
        'image' => 'The :attribute must be a valid image file.',
        'mimes' => 'The :attribute must be one of the following file types: :values.',
        'in' => 'The selected :attribute is not valid.',
        'exists' => 'The selected :attribute does not exist.',
        'integer' => 'The :attribute must be a whole number.',
        'array' => 'The :attribute must be a valid list of items.',
        'date' => 'The :attribute must be a valid date.',
        'after_or_equal' => 'The :attribute must be on or after :date.',
    ],

    'auth' => [
        'registered' => 'Your account has been created successfully.',
        'logged_in' => 'You have signed in successfully.',
        'logged_out' => 'You have signed out successfully.',
        'profile_fetched' => 'Your profile was retrieved successfully.',
        'invalid_credentials' => 'The credentials provided are incorrect, or your account is inactive.',
        'invalid_api_key' => 'The API key is missing or invalid.',
        'unauthenticated' => 'Authentication is required to access this resource.',
        'token_expired' => 'Your session has expired. Please sign in again.',
        'reset_code_sent' => 'If an active account exists with that email, a password reset code has been sent.',
        'invalid_reset_token' => 'The password reset code is invalid.',
        'reset_token_expired' => 'The password reset code has expired.',
        'password_reset_success' => 'Your password has been reset successfully.',
        'invalid_current_password' => 'The current password you entered is incorrect.',
        'password_changed' => 'Your password has been changed successfully.',
    ],

    'users' => [
        'table_fetched' => 'User table data retrieved successfully.',
        'list_fetched' => 'User list retrieved successfully.',
        'dropdown_fetched' => 'User options retrieved successfully.',
        'fetched' => 'User details retrieved successfully.',
        'created' => 'The user has been created successfully.',
        'updated' => 'The user has been updated successfully.',
        'deleted' => 'The user has been deleted successfully.',
        'restored' => 'The user has been restored successfully.',
    ],

    'rbac' => [
        'roles_fetched' => 'Roles retrieved successfully.',
        'roles_dropdown_fetched' => 'Role options retrieved successfully.',
        'permissions_fetched' => 'Permissions retrieved successfully.',
        'role_created' => 'The role has been created successfully.',
        'role_permissions_updated' => 'The role permissions have been updated successfully.',
        'user_roles_updated' => 'The user roles have been updated successfully.',
        'unauthorized' => 'You are not authorized to perform this action.',
    ],

    'login_histories' => [
        'list_fetched' => 'Login history retrieved successfully.',
        'fetched' => 'Login history details retrieved successfully.',
        'deleted' => 'Login history record has been deleted successfully.',
    ],

    'smtp' => [
        'list_fetched' => 'SMTP settings retrieved successfully.',
        'dropdown_fetched' => 'SMTP options retrieved successfully.',
        'fetched' => 'SMTP setting details retrieved successfully.',
        'created' => 'SMTP setting has been created successfully.',
        'updated' => 'SMTP setting has been updated successfully.',
        'deleted' => 'SMTP setting has been deleted successfully.',
        'test_queued' => 'Test email has been queued for delivery.',
        'test_sent' => 'Test email has been sent successfully.',
    ],

    'email_logs' => [
        'list_fetched' => 'Email logs retrieved successfully.',
        'fetched' => 'Email log details retrieved successfully.',
        'deleted' => 'Email log record has been deleted successfully.',
    ],

    'branding' => [
        'fetched' => 'Branding settings retrieved successfully.',
        'updated' => 'Branding settings have been updated successfully.',
    ],
];
