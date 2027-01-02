<?php

namespace TSJIPPY;

if (! defined('ABSPATH')) exit;

add_action('show_user_profile', __NAMESPACE__ . '\extraUserRoles');
add_action('edit_user_profile', __NAMESPACE__ . '\extraUserRoles');
/**
 * Add the possibilty to select multiple roles in the /wp-admin/users.php page
 */
function extraUserRoles($user)
{

    ?>
    <h2>User Roles</h2>
    <table class="form-table" role="presentation">
        <tbody>
            <tr class="user-roles-wrapper">
                <th><label>Role</label><br></th>
                <td>
                    <?php
                    $wpRoles  = wp_roles();
                    foreach ($wpRoles->roles as $role => $name) {
                        if (in_array($role, $user->roles)) {
                            $checked    = 'checked';
                        } else {
                            $checked    = '';
                        }

                    ?>
                        <label>
                            <input type='checkbox' name='roles[<?php echo esc_html($role); ?>]' value='<?php echo esc_attr($role); ?>' <?php echo esc_html($checked); ?>>
                            <?php echo esc_html($name['name']); ?>
                            <i>
                                <?php 
                                /**
                                 * Filters the role description
                                 * 
                                 * @param string $roleDescription  The description of a user role
                                 * @param string $role             The role slug
                                 */
                                echo esc_html(apply_filters('tsjippy-user-management-role-description', '', $role)); 
                                ?>
                            </i>
                        </label><br>
                        <?php
                    }
                        ?>
                </td>
            </tr>
        </tbody>
    </table>

    <?php
}

add_action('personal_options_update', __NAMESPACE__ . '\saveExtraUserRoles');
add_action('edit_user_profile-update', __NAMESPACE__ . '\saveExtraUserRoles');

/**
 * Saves the selected user roles from the /wp-admin/users.php page
 */
function saveExtraUserRoles($userId, $newRoles = [])
{
    // Check if the current user can edit this user.
    if (!current_user_can('edit_user', $userId)) {
        return false;
    }

    $user = get_userdata($userId);

    if (!$user) {
        return false;
    }

    $userRoles = array_fill_keys($user->roles, true);

    // Get submitted roles.
    if (empty($newRoles) && !empty($_POST['roles'])) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing
        $newRoles = (array) $_POST['roles'];
    }

    $newRoles = array_map('sanitize_key', (array) $newRoles);
    $newRoles = array_values(array_unique($newRoles));

    // Check permission to promote users.
    if (!current_user_can('promote_user', $userId)) {
        return false;
    }

    // Prevent assigning roles the current user cannot assign.
    $editableRoles = array_keys(get_editable_roles());

    foreach ($newRoles as $role) {
        if (!in_array($role, $editableRoles, true)) {
            return false;
        }
    }

    /**
     * Runs after the roles of a user got changed.
     *
     * @param WP_User $user     The WP user object.
     * @param array   $newRoles The updated roles.
     */
    
    // Add new roles.
    foreach ($newRoles as $role) {
        if (!isset($userRoles[$role])) {
            $user->add_role($role);
        }
    }

    // Remove old roles.
    foreach (array_keys($userRoles) as $role) {
        if (!in_array($role, $newRoles, true)) {
            $user->remove_role($role);
        }
    }

    do_action('tsjippy-roles-changed', $user, $newRoles);

    return true;
}

add_filter('tsjippy-user-management-role-description', __NAMESPACE__ . '\roleDescriptions', 10, 2);
/**
 * Filters the role description
 * 
 * @param string $description  The description of a user role
 * @param string $role         The role slug
 */
function roleDescriptions($description, $role)
{
    switch ($role) {
        case 'administrator':
            $description    = 'Access to all the administration features';
            break;
        case 'editor':
            $description    = 'Can publish and edit all posts';
            break;
        case 'author':
            $description    = 'Can publish and edit own content';
            break;
        case 'contributor':
            $description    = 'Can write and manage their own posts but cannot publish them';
            break;
        case 'subscriber':
            $description    = 'Can only view';
            break;
        case 'revisor':
            $description    = 'Can submit content for review <strong>-- Default role</strong>';
            break;
    }

    return $description;
}
