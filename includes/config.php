<?php
// Global configuration
// Adjust BASE_URL to your deployment root (e.g., '/' or '/FoodFusion/')
if (!defined('BASE_URL')) {
	define('BASE_URL', '/FoodFusion/');
}

if (!function_exists('url')) {
	function url($path) {
		$trimmed = ltrim($path, '/');
		return BASE_URL . $trimmed;
	}
}
?> 