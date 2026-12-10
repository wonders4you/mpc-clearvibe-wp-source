<?php
/**
 * MPC-ClearVibe-WP
 * Copyright (C) 2024-2026 Tomasz Urban (https://wonders4you.com/)
 *
 * MCP Prompts: pre-configured templates for AI agents.
 *
 * Prompts generate structured messages that AI clients can use to
 * guide workflows. Each prompt has input parameters and returns
 * a { messages: [...] } structure with role and content.
 *
 * @package MPC_ClearVibe_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * MCP prompt abilities.
 */
class MPC_ClearVibe_WP_Prompts {

	/**
	 * Get ability definitions.
	 *
	 * @return array
	 */
	public static function get_abilities(): array {
		return array(
			'mpc-clearvibe-wp/prompts-write-blog-post'     => self::write_blog_post_prompt(),
			'mpc-clearvibe-wp/prompts-summarize-comments'  => self::summarize_comments_prompt(),
			'mpc-clearvibe-wp/prompts-seo-description'     => self::seo_description_prompt(),
			'mpc-clearvibe-wp/prompts-review-post'         => self::review_post_prompt(),
			'mpc-clearvibe-wp/prompts-draft-from-outline'  => self::draft_from_outline_prompt(),
			'mpc-clearvibe-wp/prompts-improve-readability' => self::improve_readability_prompt(),
			'mpc-clearvibe-wp/prompts-weekly-summary'      => self::weekly_summary_prompt(),
		);
	}

	/**
	 * Common meta for prompts.
	 *
	 * @param float $priority Priority (0.0–1.0).
	 * @return array
	 */
	private static function prompt_meta( float $priority = 0.5 ): array {
		return array(
			'public'       => true,
			'show_in_rest' => true,
			'mcp'          => array(
				'type'        => 'prompt',
				'annotations' => array(
					'audience' => array( 'user', 'assistant' ),
					'priority' => $priority,
				),
			),
		);
	}

	/**
	 * Write blog post prompt.
	 *
	 * @return array
	 */
	private static function write_blog_post_prompt(): array {
		return array(
			'label'               => __( 'Write Blog Post', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Generates a prompt for writing a new blog post about a given topic, using the site name and description for context.', 'mpc-clearvibe-wp' ),
			'category'            => 'prompts',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'topic'   => array(
						'type'        => 'string',
						'description' => __( 'The topic to write about.', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'tone'    => array(
						'type'        => 'string',
						'description' => __( 'Writing tone.', 'mpc-clearvibe-wp' ),
						'enum'        => array( 'professional', 'casual', 'informative', 'persuasive' ),
						'default'     => 'informative',
					),
					'keywords' => array(
						'type'        => 'array',
						'description' => __( 'SEO keywords to include.', 'mpc-clearvibe-wp' ),
						'items'       => array( 'type' => 'string' ),
					),
				),
				'required'             => array( 'topic' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'messages' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
				'required'   => array( 'messages' ),
			),
			'execute_callback'    => array( __CLASS__, 'write_blog_post' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::prompt_meta( 0.8 ),
		);
	}

	/**
	 * Summarize comments prompt.
	 *
	 * @return array
	 */
	private static function summarize_comments_prompt(): array {
		return array(
			'label'               => __( 'Summarize Comments', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Generates a prompt for summarizing pending comments for moderation. Includes recent pending comments as context.', 'mpc-clearvibe-wp' ),
			'category'            => 'prompts',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'status' => array(
						'type'        => 'string',
						'description' => __( 'Comment status to summarize.', 'mpc-clearvibe-wp' ),
						'enum'        => array( 'hold', 'approve', 'spam' ),
						'default'     => 'hold',
					),
					'limit'  => array(
						'type'        => 'integer',
						'description' => __( 'Maximum number of comments to include.', 'mpc-clearvibe-wp' ),
						'default'     => 20,
						'minimum'     => 1,
						'maximum'     => 50,
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'messages' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
				'required'   => array( 'messages' ),
			),
			'execute_callback'    => array( __CLASS__, 'summarize_comments' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'moderate_comments' ),
			'meta'                => self::prompt_meta( 0.7 ),
		);
	}

	/**
	 * SEO description prompt.
	 *
	 * @return array
	 */
	private static function seo_description_prompt(): array {
		return array(
			'label'               => __( 'SEO Description', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Generates a prompt for creating an SEO meta description for a specific post. Includes the post title and content as context.', 'mpc-clearvibe-wp' ),
			'category'            => 'prompts',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the post to generate a description for.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'max_length' => array(
						'type'        => 'integer',
						'description' => __( 'Maximum character length for the description.', 'mpc-clearvibe-wp' ),
						'default'     => 160,
						'minimum'     => 50,
						'maximum'     => 300,
					),
				),
				'required'             => array( 'post_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'messages' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
				'required'   => array( 'messages' ),
			),
			'execute_callback'    => array( __CLASS__, 'seo_description' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::prompt_meta( 0.8 ),
		);
	}

	/**
	 * Review post prompt.
	 *
	 * @return array
	 */
	private static function review_post_prompt(): array {
		return array(
			'label'               => __( 'Review Post', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Generates a prompt for reviewing a post for SEO, readability, and content quality. Includes the post content as context.', 'mpc-clearvibe-wp' ),
			'category'            => 'prompts',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the post to review.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
					'focus'   => array(
						'type'        => 'array',
						'description' => __( 'Areas to focus the review on.', 'mpc-clearvibe-wp' ),
						'items'       => array(
							'type' => 'string',
							'enum' => array( 'seo', 'readability', 'grammar', 'structure', 'tone' ),
						),
						'default'     => array( 'seo', 'readability' ),
					),
				),
				'required'             => array( 'post_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'messages' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
				'required'   => array( 'messages' ),
			),
			'execute_callback'    => array( __CLASS__, 'review_post' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::prompt_meta( 0.7 ),
		);
	}

	/**
	 * Draft from outline prompt.
	 *
	 * @return array
	 */
	private static function draft_from_outline_prompt(): array {
		return array(
			'label'               => __( 'Draft From Outline', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Generates a prompt for drafting a full post from a provided outline. Uses the site context for tone and style.', 'mpc-clearvibe-wp' ),
			'category'            => 'prompts',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'outline'  => array(
						'type'        => 'string',
						'description' => __( 'The post outline (markdown or plain text).', 'mpc-clearvibe-wp' ),
						'minLength'   => 1,
					),
					'post_type' => array(
						'type'        => 'string',
						'description' => __( 'Target post type.', 'mpc-clearvibe-wp' ),
						'enum'        => array( 'post', 'page' ),
						'default'     => 'post',
					),
				),
				'required'             => array( 'outline' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'messages' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
				'required'   => array( 'messages' ),
			),
			'execute_callback'    => array( __CLASS__, 'draft_from_outline' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::prompt_meta( 0.6 ),
		);
	}

	/**
	 * Improve readability prompt.
	 *
	 * @return array
	 */
	private static function improve_readability_prompt(): array {
		return array(
			'label'               => __( 'Improve Readability', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Generates a prompt for improving the readability of a specific post. Includes the post content and suggests concrete improvements.', 'mpc-clearvibe-wp' ),
			'category'            => 'prompts',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'post_id' => array(
						'type'        => 'integer',
						'description' => __( 'ID of the post to improve.', 'mpc-clearvibe-wp' ),
						'minimum'     => 1,
					),
				),
				'required'             => array( 'post_id' ),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'messages' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
				'required'   => array( 'messages' ),
			),
			'execute_callback'    => array( __CLASS__, 'improve_readability' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'edit_posts' ),
			'meta'                => self::prompt_meta( 0.6 ),
		);
	}

	/**
	 * Weekly summary prompt.
	 *
	 * @return array
	 */
	private static function weekly_summary_prompt(): array {
		return array(
			'label'               => __( 'Weekly Summary', 'mpc-clearvibe-wp' ),
			'description'         => __( 'Generates a prompt for creating a weekly content summary. Includes posts published in the last 7 days as context.', 'mpc-clearvibe-wp' ),
			'category'            => 'prompts',
			'input_schema'        => array(
				'type'                 => 'object',
				'properties'           => array(
					'days' => array(
						'type'        => 'integer',
						'description' => __( 'Number of days to look back.', 'mpc-clearvibe-wp' ),
						'default'     => 7,
						'minimum'     => 1,
						'maximum'     => 90,
					),
				),
				'additionalProperties' => false,
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'messages' => array(
						'type'  => 'array',
						'items' => array( 'type' => 'object' ),
					),
				),
				'required'   => array( 'messages' ),
			),
			'execute_callback'    => array( __CLASS__, 'weekly_summary' ),
			'permission_callback' => MPC_ClearVibe_WP_Loader::require_cap( 'read' ),
			'meta'                => self::prompt_meta( 0.5 ),
		);
	}

	/* ============================================================
	 * Execute callbacks — return { messages: [...] } structure
	 * ============================================================ */

	/**
	 * Write blog post prompt.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function write_blog_post( $input = null ): array {
		$input    = is_array( $input ) ? $input : array();
		$topic    = $input['topic'] ?? '';
		$tone     = $input['tone'] ?? 'informative';
		$keywords = $input['keywords'] ?? array();
		$site     = get_bloginfo( 'name' );
		$tagline  = get_bloginfo( 'description' );

		$keyword_str = ! empty( $keywords ) ? implode( ', ', (array) $keywords ) : 'none specified';

		$text = sprintf(
			"You are writing a blog post for \"%s\" (%s).\n\n" .
			"Topic: %s\n" .
			"Tone: %s\n" .
			"SEO keywords: %s\n\n" .
			"Write a well-structured blog post with:\n" .
			"1. An engaging title (max 60 characters)\n" .
			"2. A compelling introduction (2-3 sentences)\n" .
			"3. 3-5 sections with H2 headings\n" .
			"4. A conclusion with a call to action\n" .
			"5. Natural integration of the SEO keywords\n\n" .
			"Use WordPress block editor compatible HTML (<!-- wp:paragraph --> tags).",
			esc_html( $site ),
			esc_html( $tagline ),
			esc_html( $topic ),
			esc_html( $tone ),
			esc_html( $keyword_str )
		);

		return array(
			'messages' => array(
				array(
					'role'    => 'user',
					'content' => array(
						'type' => 'text',
						'text' => $text,
					),
				),
			),
		);
	}

	/**
	 * Summarize comments prompt.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function summarize_comments( $input = null ): array {
		$input  = is_array( $input ) ? $input : array();
		$status = $input['status'] ?? 'hold';
		$limit  = min( isset( $input['limit'] ) ? (int) $input['limit'] : 20, 50 );

		$comments = get_comments(
			array(
				'status' => $status,
				'number' => $limit,
				'orderby' => 'comment_date',
				'order'   => 'DESC',
			)
		);

		$comment_list = array();
		foreach ( $comments as $comment ) {
			$comment_list[] = sprintf(
				"- [ID %d] %s on post %d: %s",
				$comment->comment_ID,
				esc_html( $comment->comment_author ),
				$comment->comment_post_ID,
				esc_html( wp_trim_words( $comment->comment_content, 30 ) )
			);
		}

		$comments_text = ! empty( $comment_list )
			? implode( "\n", $comment_list )
			: 'No comments found with this status.';

		$text = sprintf(
			"Summarize the following %d comments (status: %s) for moderation:\n\n%s\n\n" .
			"Provide:\n" .
			"1. A brief summary of overall sentiment\n" .
			"2. Any comments that look like spam or require deletion\n" .
			"3. Any comments that should be approved\n" .
			"4. Recommended actions for each category",
			count( $comments ),
			esc_html( $status ),
			$comments_text
		);

		return array(
			'messages' => array(
				array(
					'role'    => 'user',
					'content' => array(
						'type' => 'text',
						'text' => $text,
					),
				),
			),
		);
	}

	/**
	 * SEO description prompt.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function seo_description( $input = null ): array|\WP_Error {
		$input      = is_array( $input ) ? $input : array();
		$post_id    = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		$max_length = isset( $input['max_length'] ) ? (int) $input['max_length'] : 160;

		$post = get_post( $post_id );
		if ( ! $post ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Post not found.', 'mpc-clearvibe-wp' ) );
		}

		$content = wp_strip_all_tags( $post->post_content );
		$content = wp_trim_words( $content, 100 );

		$text = sprintf(
			"Generate an SEO meta description for the following post.\n\n" .
			"Title: %s\n" .
			"Content excerpt: %s\n\n" .
			"Requirements:\n" .
			"1. Maximum %d characters\n" .
			"2. Include the primary topic\n" .
			"3. Compelling and click-worthy but not clickbait\n" .
			"4. No quotes or special characters\n" .
			"5. A single sentence or two\n\n" .
			"Return only the meta description text, nothing else.",
			esc_html( $post->post_title ),
			esc_html( $content ),
			$max_length
		);

		return array(
			'messages' => array(
				array(
					'role'    => 'user',
					'content' => array(
						'type' => 'text',
						'text' => $text,
					),
				),
			),
		);
	}

	/**
	 * Review post prompt.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function review_post( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;
		$focus   = $input['focus'] ?? array( 'seo', 'readability' );

		$post = get_post( $post_id );
		if ( ! $post ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Post not found.', 'mpc-clearvibe-wp' ) );
		}

		$focus_str = implode( ', ', (array) $focus );

		$text = sprintf(
			"Review the following blog post for: %s\n\n" .
			"Title: %s\n" .
			"URL: %s\n" .
			"Content:\n%s\n\n" .
			"Provide:\n" .
			"1. An overall quality score (1-10)\n" .
			"2. Specific issues found for each focus area\n" .
			"3. Concrete, actionable suggestions for improvement\n" .
			"4. A revised version of any problematic sections",
			esc_html( $focus_str ),
			esc_html( $post->post_title ),
			esc_url( get_permalink( $post->ID ) ),
			$post->post_content
		);

		return array(
			'messages' => array(
				array(
					'role'    => 'user',
					'content' => array(
						'type' => 'text',
						'text' => $text,
					),
				),
			),
		);
	}

	/**
	 * Draft from outline prompt.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function draft_from_outline( $input = null ): array {
		$input     = is_array( $input ) ? $input : array();
		$outline   = $input['outline'] ?? '';
		$post_type = $input['post_type'] ?? 'post';
		$site      = get_bloginfo( 'name' );

		$text = sprintf(
			"Draft a full %s for \"%s\" based on the following outline.\n\n" .
			"Outline:\n%s\n\n" .
			"Requirements:\n" .
			"1. Expand each section into full paragraphs\n" .
			"2. Add transitions between sections\n" .
			"3. Include an engaging introduction\n" .
			"4. End with a conclusion and call to action\n" .
			"5. Use WordPress block editor HTML (<!-- wp:paragraph --> tags)\n" .
			"6. Match the tone and style of the site",
			'post' === $post_type ? 'blog post' : 'page',
			esc_html( $site ),
			$outline
		);

		return array(
			'messages' => array(
				array(
					'role'    => 'user',
					'content' => array(
						'type' => 'text',
						'text' => $text,
					),
				),
			),
		);
	}

	/**
	 * Improve readability prompt.
	 *
	 * @param mixed $input Input data.
	 * @return array|\WP_Error
	 */
	public static function improve_readability( $input = null ): array|\WP_Error {
		$input   = is_array( $input ) ? $input : array();
		$post_id = isset( $input['post_id'] ) ? (int) $input['post_id'] : 0;

		$post = get_post( $post_id );
		if ( ! $post ) {
			return new \WP_Error( 'mpc_clearvibe_wp_not_found', __( 'Post not found.', 'mpc-clearvibe-wp' ) );
		}

		$text = sprintf(
			"Improve the readability of the following post.\n\n" .
			"Title: %s\n" .
			"Content:\n%s\n\n" .
			"Focus on:\n" .
			"1. Shortening long sentences (aim for max 20 words)\n" .
			"2. Breaking up long paragraphs (aim for max 3-4 sentences)\n" .
			"3. Using simpler vocabulary where possible\n" .
			"4. Adding subheadings for structure\n" .
			"5. Using active voice\n\n" .
			"Return the improved content in WordPress block editor HTML format.",
			esc_html( $post->post_title ),
			$post->post_content
		);

		return array(
			'messages' => array(
				array(
					'role'    => 'user',
					'content' => array(
						'type' => 'text',
						'text' => $text,
					),
				),
			),
		);
	}

	/**
	 * Weekly summary prompt.
	 *
	 * @param mixed $input Input data.
	 * @return array
	 */
	public static function weekly_summary( $input = null ): array {
		$input = is_array( $input ) ? $input : array();
		$days  = isset( $input['days'] ) ? (int) $input['days'] : 7;

		$query = new \WP_Query(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'date_query'     => array(
					array(
						'column' => 'post_date',
						'after'  => sprintf( '%d days ago', $days ),
					),
				),
			)
		);

		$posts_list = array();
		foreach ( $query->posts as $post ) {
			$posts_list[] = sprintf(
				"- [%s] %s (%s)",
				$post->post_date,
				esc_html( $post->post_title ),
				esc_url( get_permalink( $post->ID ) )
			);
		}

		$posts_text = ! empty( $posts_list )
			? implode( "\n", $posts_list )
			: 'No posts were published in this period.';

		$text = sprintf(
			"Create a weekly summary for \"%s\" covering the last %d days.\n\n" .
			"Posts published:\n%s\n\n" .
			"Provide:\n" .
			"1. A brief overview of the week's content themes\n" .
			"2. Highlights of the most important posts\n" .
			"3. Suggested topics for next week based on the patterns\n" .
			"4. A short social media post promoting the week's content",
			esc_html( get_bloginfo( 'name' ) ),
			$days,
			$posts_text
		);

		return array(
			'messages' => array(
				array(
					'role'    => 'user',
					'content' => array(
						'type' => 'text',
						'text' => $text,
					),
				),
			),
		);
	}
}
