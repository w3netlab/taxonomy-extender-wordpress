<?php
/**
 * Block and term list tests.
 *
 * @package TaxonomyExtender
 */

use function TaxonomyExtender\Modules\TermSelector\sort_terms_by_hierarchy;

/**
 * Covers the two blocks and the order of the term list.
 */
class Taxext_Blocks_Test extends WP_UnitTestCase {

	/**
	 * Both blocks work in the editor iframe, which needs API version 3.
	 */
	public function test_blocks_are_registered() {
		foreach ( array( 'enhanced-categories', 'enhanced-tag-cloud' ) as $name ) {
			$block = WP_Block_Type_Registry::get_instance()->get_registered( 'taxonomy-extender/' . $name );
			$this->assertInstanceOf( 'WP_Block_Type', $block );
			$this->assertSame( 3, $block->api_version );
		}
	}

	/**
	 * Every place that holds the version number has the same one.
	 */
	public function test_version_numbers_match() {
		$header = get_file_data(
			TAXEXT_FILE,
			array(
				'version' => 'Version',
				'wp'      => 'Requires at least',
				'php'     => 'Requires PHP',
			)
		);
		$readme = get_file_data(
			TAXEXT_DIR . 'readme.txt',
			array(
				'version' => 'Stable tag',
				'wp'      => 'Requires at least',
				'php'     => 'Requires PHP',
			)
		);

		$this->assertSame( TAXEXT_VERSION, $header['version'] );
		$this->assertSame( $header, $readme );

		foreach ( array( 'enhanced-categories', 'enhanced-tag-cloud' ) as $name ) {
			$metadata = wp_json_file_decode( TAXEXT_DIR . 'blocks/' . $name . '/block.json', array( 'associative' => true ) );
			$this->assertSame( TAXEXT_VERSION, $metadata['version'] );
		}
	}

	/**
	 * Excluded terms are hidden and titles are escaped.
	 */
	public function test_categories_block_hides_excluded_terms() {
		$fruit  = self::factory()->category->create( array( 'name' => 'Fruit' ) );
		$secret = self::factory()->category->create( array( 'name' => 'Secret' ) );
		self::factory()->post->create( array( 'post_category' => array( $fruit, $secret ) ) );

		foreach ( array( 'false', 'true' ) as $dropdown ) {
			$output = do_blocks( '<!-- wp:taxonomy-extender/enhanced-categories {"title":"A & B","displayAsDropdown":' . $dropdown . ',"excludedTermIds":[' . $secret . ']} /-->' );

			$this->assertStringContainsString( 'Fruit', $output );
			$this->assertStringNotContainsString( 'Secret', $output );
			$this->assertStringContainsString( 'A &amp; B</h2>', $output );
		}
	}

	/**
	 * With the hierarchy on, sub-categories are hidden with their parent.
	 */
	public function test_categories_block_hides_sub_categories() {
		$fruit  = self::factory()->category->create( array( 'name' => 'Fruit' ) );
		$secret = self::factory()->category->create( array( 'name' => 'Secret' ) );
		$child  = self::factory()->category->create(
			array(
				'name'   => 'Child',
				'parent' => $secret,
			)
		);
		self::factory()->post->create( array( 'post_category' => array( $fruit, $secret, $child ) ) );

		foreach ( array( 'false', 'true' ) as $dropdown ) {
			foreach ( array( 'false', 'true' ) as $hierarchy ) {
				$output = do_blocks( '<!-- wp:taxonomy-extender/enhanced-categories {"displayAsDropdown":' . $dropdown . ',"showHierarchy":' . $hierarchy . ',"excludedTermIds":[' . $secret . ']} /-->' );
				$case   = "dropdown=$dropdown hierarchy=$hierarchy";

				$this->assertStringContainsString( 'Fruit', $output, $case );
				$this->assertStringNotContainsString( 'Secret', $output, $case );
				$is_listed = false !== strpos( $output, 'Child' );
				$this->assertSame( 'false' === $hierarchy, $is_listed, $case );
			}
		}
	}

	/**
	 * Excluded tags are hidden.
	 */
	public function test_tag_cloud_block_hides_excluded_terms() {
		self::factory()->post->create( array( 'tags_input' => array( 'apple', 'hidden' ) ) );
		$hidden = get_term_by( 'name', 'hidden', 'post_tag' );
		$output = do_blocks( '<!-- wp:taxonomy-extender/enhanced-tag-cloud {"excludedTermIds":[' . $hidden->term_id . ']} /-->' );

		$this->assertStringContainsString( 'apple', $output );
		$this->assertStringNotContainsString( 'hidden', $output );
	}

	/**
	 * WordPress does not save a default title, so it must be translated on output.
	 */
	public function test_default_titles_are_translated() {
		$translate = static function ( $translation, $text, $domain ) {
			return 'taxonomy-extender' === $domain && in_array( $text, array( 'Categories', 'Tags' ), true ) ? 'XX ' . $text : $translation;
		};

		add_filter( 'gettext', $translate, 10, 3 );
		$categories = do_blocks( '<!-- wp:taxonomy-extender/enhanced-categories /-->' );
		$tags       = do_blocks( '<!-- wp:taxonomy-extender/enhanced-tag-cloud /-->' );
		$custom     = do_blocks( '<!-- wp:taxonomy-extender/enhanced-categories {"title":"Topics"} /-->' );
		$empty      = do_blocks( '<!-- wp:taxonomy-extender/enhanced-categories {"title":""} /-->' );
		remove_filter( 'gettext', $translate, 10 );

		$this->assertStringContainsString( '>XX Categories</h2>', $categories );
		$this->assertStringContainsString( '>XX Tags</h2>', $tags );
		$this->assertStringContainsString( '>Topics</h2>', $custom );
		$this->assertStringNotContainsString( '<h2', $empty );
	}

	/**
	 * Children are listed directly below their parent.
	 */
	public function test_terms_are_sorted_as_a_tree() {
		$zoo     = self::factory()->category->create( array( 'name' => 'Zoo' ) );
		$middle  = self::factory()->category->create( array( 'name' => 'Middle' ) );
		$apple   = self::factory()->category->create(
			array(
				'name'   => 'Apple',
				'parent' => $zoo,
			)
		);
		$bear    = self::factory()->category->create(
			array(
				'name'   => 'Bear',
				'parent' => $apple,
			)
		);
		$include = array( $zoo, $middle, $apple, $bear );
		$terms   = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => false,
				'include'    => $include,
				'orderby'    => 'name',
			)
		);

		$this->assertSame( array( $middle, $zoo, $apple, $bear ), wp_list_pluck( sort_terms_by_hierarchy( $terms ), 'term_id' ) );
	}

	/**
	 * Terms without a listed parent, or in a broken loop, are never lost.
	 */
	public function test_tree_sort_never_loses_terms() {
		$terms = array(
			(object) array(
				'term_id' => 1,
				'parent'  => 99,
			),
			(object) array(
				'term_id' => 2,
				'parent'  => 3,
			),
			(object) array(
				'term_id' => 3,
				'parent'  => 2,
			),
		);

		$ids = wp_list_pluck( sort_terms_by_hierarchy( $terms ), 'term_id' );
		sort( $ids );
		$this->assertSame( array( 1, 2, 3 ), $ids );
	}
}
