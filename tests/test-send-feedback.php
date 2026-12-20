<?php
// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * ampforwp_send_feedback() (includes/mb-helper-function.php) sends the deactivation feedback mail
 * only for a user who can manage plugins and with the nonce printed in the feedback form.
 *
 * @group ajax
 */
class AMPforWP_Send_Feedback_Test extends WP_Ajax_UnitTestCase {

    private $mails = 0;

    public function set_up() {
        parent::set_up();
        $this->mails = 0;
        // admin-ajax.php fires admin_init; keep core's update checks off the network in tests.
        remove_action( 'admin_init', '_maybe_update_core' );
        remove_action( 'admin_init', '_maybe_update_plugins' );
        remove_action( 'admin_init', '_maybe_update_themes' );
        // Count mails instead of sending them.
        add_filter( 'pre_wp_mail', array( $this, 'count_mail' ) );
    }

    public function tear_down() {
        remove_filter( 'pre_wp_mail', array( $this, 'count_mail' ) );
        parent::tear_down();
    }

    public function count_mail() {
        $this->mails++;
        return true;
    }

    private function send( $reason, $with_nonce ) {
        $form = array(
            'ampforwp_disable_reason' => $reason,
            'ampforwp_disable_text'   => array( 'two words' ),
        );
        if ( $with_nonce ) {
            $form['ampforwp_feedback_nonce'] = wp_create_nonce( 'ampforwp_send_feedback' );
        }
        $_POST['data'] = http_build_query( $form );
        try {
            $this->_handleAjax( 'ampforwp_send_feedback' );
        } catch ( WPDieException $e ) {
            // The handler always ends with wp_die().
            unset( $e );
        }
    }

    public function test_subscriber_cannot_send() {
        $this->_setRole( 'subscriber' );
        $this->send( 'other', true );
        $this->assertSame( 0, $this->mails );
    }

    public function test_admin_without_nonce_cannot_send() {
        $this->_setRole( 'administrator' );
        $this->send( 'other', false );
        $this->assertSame( 0, $this->mails );
    }

    // Accepted case: the form as the Plugins screen sends it.
    public function test_admin_with_nonce_sends_one_mail() {
        $this->_setRole( 'administrator' );
        $this->send( 'other', true );
        $this->assertSame( 1, $this->mails );
    }

    // Unchanged: reasons outside the allowlist send nothing.
    public function test_reason_outside_allowlist_sends_nothing() {
        $this->_setRole( 'administrator' );
        $this->send( 'temporary', true );
        $this->assertSame( 0, $this->mails );
    }
}
