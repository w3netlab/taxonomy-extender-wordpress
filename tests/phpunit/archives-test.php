<?php
/**
 * Page taxonomy and archive tests.
 *
 * @package TaxonomyExtender
 */

/**
 * Covers categories and tags on pages, and pages in archives.
 */
class Taxext_Archives_Test extends WP_UnitTestCase {

	/**
	 * Category ID.
	 *
	 * @var int
	 */
	private $category;

	/**
	 * Creates a post and a page in the same category and tag.
	 */
	public function set_up() {
		parent::set_up();
		delete_option( 'taxext_settings' );

		$this->category = self::factory()->category->create( array( 'slug' => 'shared' ) );

		foreach ( array( 'post', 'page' ) as $type ) {
			$id = self::factory()->post->create(
				array(
					'post_type'  => $type,
					'post_title' => 'The ' . $type,
				)
			);
			wp_set_post_terms( $id, array( $this->category ), 'category' );
			wp_set_post_terms( $id, array( 'shared-tag' ), 'post_tag' );
		}
	}

	/**
	 * Returns the post types in the current archive.
	 *
	 * @return string[]
	 */
	private function get_archive_types() {
		$types = wp_list_pluck( $GLOBALS['wp_query']->posts, 'post_type' );
		sort( $types );
		return $types;
	}

	/**
	 * Pages can have categories and tags.
	 */
	public function test_pages_support_both_taxonomies() {
		$this->assertTrue( is_object_in_taxonomy( 'page', 'category' ) );
		$this->assertTrue( is_object_in_taxonomy( 'page', 'post_tag' ) );
	}

	/**
	 * Pages are listed in both archives by default.
	 */
	public function test_pages_are_in_archives() {
		$this->go_to( get_category_link( $this->category ) );
		$this->assertSame( array( 'page', 'post' ), $this->get_archive_types() );

		$this->go_to( get_tag_link( get_term_by( 'name', 'shared-tag', 'post_tag' ) ) );
		$this->assertSame( array( 'page', 'post' ), $this->get_archive_types() );
	}

	/**
	 * Each archive has its own switch.
	 */
	public function test_archives_can_be_switched_off_separately() {
		update_option( 'taxext_settings', array( 'include_pages_category_archives' => 0 ) );

		$this->go_to( get_category_link( $this->category ) );
		$this->assertSame( array( 'post' ), $this->get_archive_types() );

		$this->go_to( get_tag_link( get_term_by( 'name', 'shared-tag', 'post_tag' ) ) );
		$this->assertSame( array( 'page', 'post' ), $this->get_archive_types() );
	}

	/**
	 * Post types added by other plugins stay in the archive.
	 */
	public function test_other_post_types_are_kept() {
		$add_type = static function ( $query ) {
			if ( $query->is_category() ) {
				$query->set( 'post_type', array( 'post', 'book' ) );
			}
		};

		add_action( 'pre_get_posts', $add_type );
		$this->go_to( get_category_link( $this->category ) );
		remove_action( 'pre_get_posts', $add_type );

		$this->assertSame( array( 'post', 'book', 'page' ), $GLOBALS['wp_query']->get( 'post_type' ) );
	}
}
