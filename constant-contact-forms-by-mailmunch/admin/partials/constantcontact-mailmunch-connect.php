<form action="<?php echo esc_url(add_query_arg( array('step' => 'integrate') )); ?>" method="POST" id="constantcontact-access-token-form">
  <?php wp_nonce_field('constantcontact_mailmunch_form_action', 'constantcontact_mailmunch_form_nonce'); ?>
  <input type="hidden" name="access_token" value="" />
  <input type="hidden" name="integration_id" value="" />
</form>

<div id="mailmunch-demo-video" onclick="hideVideo()">
</div>

<div id="poststuff" class="wrap">
  <div id="post-body" class="metabox-holder columns-2">
    <div id="post-body-content">
      <h2>
        Constant Contact Forms
      </h2>

      <table class="wp-list-table widefat fixed posts integration-steps">
        <thead>
          <tr>
            <th class="active">
              <a href="<?php echo esc_url(add_query_arg( array('step' => 'connect') )); ?>">Connect to Constant Contact</a>
            </th>
            <th>Choose Constant Contact List</th>
            <th>Create Opt-In Form</th>
          </tr>
        </thead>
        <tbody>
          <tr height="50">
            <td colspan="3" class="inside-container">
              <img id="loader" src="<?php echo plugins_url( 'img/loader.gif', dirname(__FILE__) ) ?>" />

              <a id="connect-constantcontact" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'action', CONSTANTCONTACT_MAILMUNCH_PREFIX . '_connect', admin_url( 'admin-post.php' ) ), CONSTANTCONTACT_MAILMUNCH_PREFIX . '_connect' ) ); ?>">
                <img src="<?php echo plugins_url( 'img/constantcontact_logo.png', dirname(__FILE__) ) ?>" />
                <span class="button button-primary">Connect to Constant Contact</span>
              </a>

              <?php // MM-3892: shown by js/constantcontact-mailmunch-connect.js while it waits for Constant Contact. ?>
              <p id="constantcontact-connect-waiting" class="constantcontact-connect-status" style="display: none;">
                <?php esc_html_e( 'Waiting for Constant Contact… Sign in and click Allow in the Constant Contact window.', 'constant-contact-forms-by-mailmunch' ); ?>
              </p>
              <p id="constantcontact-connect-error" class="constantcontact-connect-status is-error" style="display: none;">
                <span data-reason="timeout" style="display: none;"><?php esc_html_e( "We didn't hear back from Constant Contact. Click Connect to Constant Contact to try again.", 'constant-contact-forms-by-mailmunch' ); ?></span>
                <span data-reason="unauthorized" style="display: none;"><?php esc_html_e( 'Your MailMunch sign-in has expired. Reload this page and try again.', 'constant-contact-forms-by-mailmunch' ); ?></span>
                <span data-reason="forbidden" style="display: none;"><?php esc_html_e( 'Your WordPress session has expired. Reload this page and try again.', 'constant-contact-forms-by-mailmunch' ); ?></span>
              </p>

              <div class="skip-link-container">
                <a 
                  id="skip-onboarding" 
                  href="<?php echo esc_url(add_query_arg(array('step' => 'skip_onboarding', 'nonce' => wp_create_nonce('skip_onboarding')))); ?>">
                  skip this and create a form
                </a>
            </div>
              
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div id="postbox-container-1" class="postbox-container">
      <div id="side-sortables" class="meta-box-sortables ui-sortable">
        <div class="postbox">
          <h3><span>Need Support?</span></h3>

          <div class="inside">
            <p>Need Help? <a href="https://help.mailmunch.com" target="_blank" rel="noopener noreferrer">Contact Support</a></p>

            <div class="video-trigger">
              <p>Watch our quick tour video:</p>
              <img src="<?php echo plugins_url( 'img/video.jpg', dirname(__FILE__) ) ?>" onclick="showVideo()" />
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>