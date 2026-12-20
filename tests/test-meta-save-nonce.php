<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * The post meta saved by ampforwp_title_meta_save() (templates/features.php) and
 * amp_content_editor_meta_save() (templates/custom-amp-content.php) is only written when the
 * nonce of the meta box that prints the field is valid, and only for a user who may edit the post.
 */
class AMPforWP_Meta_Save_Nonce_Test extends WP_UnitTestCase {

    private $author_id;
    private $post_id;

    public function set_up() {
        parent::set_up();
        $this->author_id = self::factory()->user->create( array( 'role' => 'author' ) );
        $this->post_id   = self::factory()->post->create( array( 'post_author' => $this->author_id, 'post_status' => 'draft' ) );
        wp_set_current_user( $this->author_id );
        $_POST = array();
    }

    public function tear_down() {
        $_POST = array();
        parent::tear_down();
    }

    private function title_nonce() {
        return wp_create_nonce( 'features.php' );
    }

    // Fires the plugin's save_post handlers the way core does after a post is saved.
    private function save( array $post ) {
        $_POST = $post;
        do_action( 'save_post', $this->post_id, get_post( $this->post_id ), true );
    }

    public function test_bogus_nonces_write_no_meta() {
        $this->save( array(
            'ampforwp_title_nonce'        => 'bogus',
            'ampforwp_ia_nonce'           => 'bogus',
            'ampforwp-amp-on-off'         => 'hide-amp',
            'ampforwp-ia-on-off'          => 'hide-ia',
            'ampforwp-redirection-on-off' => 'disable',
        ) );
        $this->assertSame( '', get_post_meta( $this->post_id, 'ampforwp-amp-on-off', true ) );
        $this->assertSame( '', get_post_meta( $this->post_id, 'ampforwp-ia-on-off', true ) );
        $this->assertSame( '', get_post_meta( $this->post_id, 'ampforwp-redirection-on-off', true ) );
    }

    public function test_missing_nonces_write_no_meta() {
        $this->save( array( 'ampforwp-amp-on-off' => 'hide-amp' ) );
        $this->assertSame( '', get_post_meta( $this->post_id, 'ampforwp-amp-on-off', true ) );
    }

    // Accepted case: the Instant Articles box (and its nonce) is only shown when that feature is on,
    // so a valid title nonce alone must still save the AMP and redirection fields.
    public function test_title_nonce_alone_saves_title_fields() {
        $this->save( array(
            'ampforwp_title_nonce'        => $this->title_nonce(),
            'ampforwp-amp-on-off'         => 'hide-amp',
            'ampforwp-redirection-on-off' => 'disable',
            'ampforwp-ia-on-off'          => 'hide-ia',
        ) );
        $this->assertSame( 'hide-amp', get_post_meta( $this->post_id, 'ampforwp-amp-on-off', true ) );
        $this->assertSame( 'disable', get_post_meta( $this->post_id, 'ampforwp-redirection-on-off', true ) );
        // The IA field belongs to the IA box, whose nonce was not sent.
        $this->assertSame( '', get_post_meta( $this->post_id, 'ampforwp-ia-on-off', true ) );
    }

    public function test_ia_nonce_saves_ia_field() {
        $this->save( array(
            'ampforwp_ia_nonce'  => $this->title_nonce(),
            'ampforwp-ia-on-off' => 'hide-ia',
        ) );
        $this->assertSame( 'hide-ia', get_post_meta( $this->post_id, 'ampforwp-ia-on-off', true ) );
    }

    // Accepted case: the infinite scroll box prints its own nonce, not the title nonce.
    public function test_infinite_scroll_ids_need_their_own_nonce() {
        $other = self::factory()->post->create();
        $ids   = wp_json_encode( array( array( 'id' => $other, 'title' => 'x' ) ) );

        $this->save( array( 'ampforwp_filtered_post_nounce' => 'bogus', 'ampforwp_filtered_post_ids' => $ids ) );
        $this->assertSame( '', get_post_meta( $this->post_id, 'ampforwp_filtered_post_ids', true ) );

        $this->save( array( 'ampforwp_filtered_post_nounce' => wp_create_nonce( 'ampforwp_filtered_post_nounce' ), 'ampforwp_filtered_post_ids' => $ids ) );
        $this->assertNotSame( '', get_post_meta( $this->post_id, 'ampforwp_filtered_post_ids', true ) );
    }

    public function test_user_who_cannot_edit_the_post_writes_no_meta() {
        // A Contributor has edit_posts, but not edit_post for another user's post.
        $contributor = self::factory()->user->create( array( 'role' => 'contributor' ) );
        wp_set_current_user( $contributor );
        $this->save( array(
            'ampforwp_title_nonce' => $this->title_nonce(),
            'ampforwp-amp-on-off'  => 'hide-amp',
        ) );
        $this->assertSame( '', get_post_meta( $this->post_id, 'ampforwp-amp-on-off', true ) );
    }

    public function test_custom_amp_content_needs_a_valid_nonce() {
        $this->save( array( 'amp_content_editor_nonce' => 'bogus', 'ampforwp_custom_sidebar_select' => 'bh-sidebar' ) );
        $this->assertSame( '', get_post_meta( $this->post_id, 'ampforwp_custom_sidebar_select', true ) );

        $this->save( array( 'amp_content_editor_nonce' => wp_create_nonce( 'custom-amp-content.php' ), 'ampforwp_custom_sidebar_select' => 'bh-sidebar' ) );
        $this->assertSame( 'bh-sidebar', get_post_meta( $this->post_id, 'ampforwp_custom_sidebar_select', true ) );
    }
}
