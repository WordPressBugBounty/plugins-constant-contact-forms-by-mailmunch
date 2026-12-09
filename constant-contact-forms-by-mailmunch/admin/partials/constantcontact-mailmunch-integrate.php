<div id="mailmunch-demo-video" onclick="hideVideo()">
</div>

<div id="poststuff" class="wrap">
  <div id="post-body" class="metabox-holder columns-2">
    <div id="post-body-content">
      <h2>
        Constant Contact Forms
      </h2>

      <table class="wp-list-table widefat fixed posts integration-steps integrate-step">
        <thead>
          <tr>
            <th>
              <a href="<?php echo esc_url(add_query_arg( array('step' => 'connect')) ); ?>">
                <img src="<?php echo plugins_url( 'img/smallcheck.png', dirname(__FILE__) ) ?>" />
                Connect to Constant Contact
              </a>
            </th>
            <th class="active">
              <a href="<?php echo esc_url(add_query_arg( array('step' => 'integrate') )); ?>">Choose Constant Contact List</a>
            </th>
            <th>Create Opt-In Form</th>
          </tr>
        </thead>
        <tbody>
          <tr height="50">
            <td colspan="3">
              <div class="inside-container">
                <?php if (!empty($lists)) { ?>
                <p>Choose a list to save your subscribers in:</p>
                <form action="<?php echo esc_url(add_query_arg( array('step' => 'final') )); ?>" method="POST">
<?php wp_nonce_field( 'mailmunch_choose_list', 'mailmunch_choose_list_nonce' ); ?>
                  <select name="list_id">
                <?php foreach ($lists as $list) { ?>
                    <option value="<?php echo esc_attr( $list['id'] ); ?>"><?php echo esc_html( $list['name'] ); ?></option>
                <?php } ?>
                  </select>
                  <input type="submit" name="action" value="Choose List" class="button button-primary" />
                </form>
                <?php } else { ?>
                <img src="<?php echo plugins_url( 'img/warning.png', dirname(__FILE__) ) ?>" />
                <?php if ( ! empty( $listsError ) ) { // MM-3892 ?>
                <div class="warning"><?php esc_html_e( "We couldn't load your Constant Contact lists. Refresh this page to try again.", 'constant-contact-forms-by-mailmunch' ); ?></div>
                <?php } else { ?>
                <div class="warning">You do not have a list on Constant Contact. Please create one and refresh this page.</div>
                <?php } ?>
                <?php } ?>

              <div class="skip-link-container">
                <a 
                  id="skip-onboarding" 
                  href="<?php echo esc_url(add_query_arg(array('step' => 'skip_onboarding', 'nonce' => wp_create_nonce('skip_onboarding')))); ?>">
                  skip this and create a form
                </a>
              </div>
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
