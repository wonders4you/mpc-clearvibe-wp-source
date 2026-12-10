<?php
/**
 * Example ability: hello-world.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hello world ability.
 */
class MPC_ClearVibe_WP_Hello {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/my-hello-world' => self::hello_ability(),
		);
	}

	/**
	 * Hello world ability.
	 *
	 * @return array
	 */
	private static function hello_ability(): array {
		return array(
			'label'               => __( 'Hello World', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Returns a greeting with the site name. Optionally accepts a custom greeting.', 'mpc-clearvibe-wp' ),
			'category'            => 'my',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'greeting' => array(
						'type'        => 'string',
						'description' => __( 'Optional greeting to use instead of the default.', 'mpc-clearvibe-wp' ),
						'default'     => __( 'Hello', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'success' => array(
						'type'        => 'boolean',
						'description' => __( 'Whether the call succeeded.', 'mpc-clearvibe-wp' ),
					),
					'message' => array(
						'type'        => 'string',
						'description' => __( 'The greeting message.', 'mpc-clearvibe-wp' ),
					),
				),
				'required'   => array( 'success', 'message' ),
			),
			'execute_callback'    => array( __CLASS__, 'hello_world' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'read' ),
			'meta'                => array(
				'public'       => true,
				'show_in_rest' => true,
				'mcp'          => array(
					'type'        => 'tool',
					'annotations' => array(
						'readonly'    => true,
						'destructive' => false,
						'idempotent'  => true,
					),
				),
			),
		);
	}

	/**
	 * Execute hello world.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function hello_world( $input = null ): array {
		$input = is_array( $input ) ? $input : array();

		$greeting = $input['greeting'] ?? __( 'Hello', 'mpc-clearvibe-wp' );
		if ( ! is_string( $greeting ) || '' === trim( $greeting ) ) {
			$greeting = __( 'Hello', 'mpc-clearvibe-wp' );
		}

		$site_name = get_bloginfo( 'name' );
		$message   = sprintf(
			/* translators: 1: Greeting, 2: Site name */
			__( '%1$s on site: %2$s', 'mpc-clearvibe-wp' ),
			esc_html( $greeting ),
			esc_html( $site_name )
		);

		return array(
			'success' => true,
			'message' => $message,
		);
	}
}
