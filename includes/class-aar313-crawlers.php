<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AAR313_Crawlers {

	public static function groups() {
		return apply_filters(
			'aar313_crawlers',
			array(
				'search'     => array( 'OAI-SearchBot', 'Claude-SearchBot', 'PerplexityBot', 'DuckAssistBot' ),
				'assistants' => array( 'ChatGPT-User', 'Claude-User', 'Perplexity-User', 'MistralAI-User' ),
				'training'   => array( 'GPTBot', 'ClaudeBot', 'anthropic-ai', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Bytespider', 'Amazonbot', 'Meta-ExternalAgent', 'cohere-ai' ),
			)
		);
	}
}
