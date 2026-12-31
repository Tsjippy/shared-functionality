<?php

namespace TSJIPPY\FRONTPAGE;

use TSJIPPY;

/**
 * @disregard 
 */
$user = wp_get_current_user();
echo esc_html( $user->display_name );