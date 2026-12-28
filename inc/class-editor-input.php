<?php

namespace LicinioEventCalendar;

defined( 'ABSPATH' ) || exit;

final class EditorInput {
	public function value(string $key): ?string {
		$value = $_POST[$key] ?? null;
		return is_string($value) ? sanitize_text_field(wp_unslash($value)) : null;
	}

	public function authorized(int $post_id, string $action): bool {
		return !(defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
			&& current_user_can('edit_post', $post_id)
			&& wp_verify_nonce($this->value($action . '_nonce') ?? '', $action);
	}
}
