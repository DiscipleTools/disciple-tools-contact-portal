<?php
if ( !defined( 'ABSPATH' ) ) { exit; } // Exit if accessed directly.


/**
 * Class DT_Contact_Portal_Magic_Link
 */
class DT_Contact_Portal_Magic_Link extends DT_Magic_Url_Base {

    public $magic = false;
    public $parts = false;
    public $page_title = 'Portal';
    public $root = "portal_app";
    public $type = 'c';
    public $post_type = 'contacts';
    private $meta_key = '';
    public $type_actions = [
        '' => "Groups",
        'groups' => "Groups",
        'map' => "Map",
        'help' => "Help",
    ];

    private static $_instance = null;
    public static function instance() {
        if ( is_null( self::$_instance ) ) {
            self::$_instance = new self();
        }
        return self::$_instance;
    } // End instance()

    public function __construct() {
        $this->meta_key = $this->root . '_' . $this->type . '_magic_key';
        parent::__construct();

        /**
         * post type and module section
         */
        add_action( 'dt_details_additional_section', [ $this, 'dt_details_additional_section' ], 30, 2 );
        add_filter( 'dt_details_additional_tiles', [ $this, 'dt_details_additional_tiles' ], 10, 2 );
        add_action( 'rest_api_init', [ $this, 'add_endpoints' ] );

        /**
         * tests if other URL
         */
        $url = dt_get_url_path();
        if ( strpos( $url, $this->root . '/' . $this->type ) === false ) {
            return;
        }
        /**
         * tests magic link parts are registered and have valid elements
         */
        if ( !$this->check_parts_match() ){
            return;
        }

        // load if valid url
        if ( 'map' === $this->parts['action'] ) {
            add_action( 'dt_blank_body', [ $this, 'map_body' ] );
        }
        else if ( 'groups' === $this->parts['action'] ) {
            add_action( 'dt_blank_body', [ $this, 'groups_body' ] );
        }
        else if ( 'help' === $this->parts['action'] ) {
            add_action( 'dt_blank_body', [ $this, 'help_body' ] );
        }
        else if ( '' === $this->parts['action'] ) {
            add_action( 'dt_blank_body', [ $this, 'groups_body' ] );
        } else {
            add_action( 'dt_blank_body', [ $this, 'groups_body' ] );
        }

        // load if valid url

        add_filter( 'dt_magic_url_base_allowed_css', [ $this, 'dt_magic_url_base_allowed_css' ], 10, 1 );
        add_filter( 'dt_magic_url_base_allowed_js', [ $this, 'dt_magic_url_base_allowed_js' ], 10, 1 );
        add_action( 'wp_enqueue_scripts', [ $this, 'scripts' ], 99 );
    }

    public function dt_magic_url_base_allowed_js( $allowed_js ) {
        $allowed_js[] = 'portal-app-'.$this->type.'-js';
        $allowed_js[] = 'jquery-touch-punch';
        $allowed_js[] = 'portal-app-domenu-js';
        $allowed_js[] = 'mapbox-gl';
        $allowed_js[] = 'introjs-js';
        return $allowed_js;
    }

    public function dt_magic_url_base_allowed_css( $allowed_css ) {
        $allowed_css[] = 'portal-app-'.$this->type.'-css';
        $allowed_css[] = 'mapbox-gl-css';
        $allowed_css[] = 'portal-app-domenu-css';
        $allowed_css[] = 'introjs-css';
        return $allowed_css;
    }

    public function scripts() {
        wp_register_script( 'jquery-touch-punch', '/wp-includes/js/jquery/jquery.ui.touch-punch.js' ); // @phpcs:ignore

        wp_enqueue_script( 'portal-app-'.$this->type.'-js', trailingslashit( plugin_dir_url( __FILE__ ) ) . 'portal-app.js', [ 'jquery' ],
            filemtime( trailingslashit( plugin_dir_path( __FILE__ ) ) .'portal-app.js' ), true );

        wp_enqueue_style( 'portal-app-'.$this->type.'-css', trailingslashit( plugin_dir_url( __FILE__ ) ) . 'portal-app.css', [],
            filemtime( trailingslashit( plugin_dir_path( __FILE__ ) ) .'portal-app.css' ) );

        wp_enqueue_script( 'portal-app-domenu-js', trailingslashit( plugin_dir_url( __FILE__ ) ) . 'jquery.domenu-0.100.77.min.js', [ 'jquery' ],
            filemtime( trailingslashit( plugin_dir_path( __FILE__ ) ) .'jquery.domenu-0.100.77.min.js' ), true );

        wp_enqueue_style( 'portal-app-domenu-css', trailingslashit( plugin_dir_url( __FILE__ ) ) . 'jquery.domenu-0.100.77.css', [],
            filemtime( trailingslashit( plugin_dir_path( __FILE__ ) ) .'jquery.domenu-0.100.77.css' ) );

        wp_enqueue_script( 'introjs-js', trailingslashit( plugin_dir_url( __FILE__ ) ) . 'intro.min.js', [ ],
            filemtime( trailingslashit( plugin_dir_path( __FILE__ ) ) .'intro.min.js' ), true );

        wp_enqueue_style( 'introjs-css', trailingslashit( plugin_dir_url( __FILE__ ) ) . 'introjs.min.css', [],
            filemtime( trailingslashit( plugin_dir_path( __FILE__ ) ) .'introjs.min.css' ) );

    }

    /**
     * Writes javascript to the footer
     *
     * @see DT_Magic_Url_Base()->footer_javascript() for default state
     */
    public function footer_javascript(){
        $post_id = $this->parts["post_id"];
        $post = DT_Posts::get_post( $this->post_type, $post_id, true, false );
        if ( is_wp_error( $post ) ){
            return;
        }
        ?>
        <script>
            let jsObject = [<?php echo json_encode([
                'map_key' => DT_Mapbox_API::get_key(),
                'root' => esc_url_raw( rest_url() ),
                'nonce' => wp_create_nonce( 'wp_rest' ),
                'parts' => $this->parts,
                'post' => $post,
                'translations' => [
                    'add' => __( 'Add Magic', 'disciple-tools-contact-portal' ),
                ],
            ]) ?>][0]
        </script>
        <?php
    }

    /**
     * Post Type Tile Examples
     */
    public function dt_details_additional_tiles( $tiles, $post_type = "" ) {
        if ( $post_type === $this->post_type ){
            $tiles["dt_contact_portal"] = [
                "label" => __( "Portal", 'disciple-tools-contact-portal' ),
                "description" => "The Portal sets up a page accessible without authentication, only the link is needed. Useful for small applications liked to this record, like quick surveys or updates."
            ];
        }
        return $tiles;
    }

    public function dt_details_additional_section( $section, $post_type ) {
        // test if campaigns post type and campaigns_app_module enabled
        if ( $post_type === $this->post_type ) {
            if ( 'dt_contact_portal' === $section ) {
                $record = DT_Posts::get_post( $post_type, get_the_ID() );
                if ( isset( $record[$this->meta_key] )) {
                    $key = $record[$this->meta_key];
                } else {
                    $key = dt_create_unique_key();
                    update_post_meta( get_the_ID(), $this->meta_key, $key );
                }
                $link = DT_Magic_URL::get_link_url( $this->root, $this->type, $key )
                ?>
                <a class="button" href="<?php echo esc_html( $link ); ?>" target="_blank">Open Link</a>
                <a class="button" id="open-portal-activity" style="cursor:pointer;">Open Activity</a>
                <script>
                    jQuery(document).ready(function(){
                        jQuery('#open-portal-activity').on('click', function(e){
                            jQuery('#modal-full-title').empty().html(`Portal Activity`)
                            jQuery('#modal-full-content').empty().html(`content`) // @todo add content logic

                            jQuery('#modal-full').foundation('open')
                        })
                    })
                </script>
                <?php
            }
        }
    }

    public function groups_body(){
        DT_Mapbox_API::geocoder_scripts();
        require_once('portal-groups-html.php');
    }

    public function map_body(){
        DT_Mapbox_API::geocoder_scripts();
        require_once('portal-map-html.php');
    }

    public function help_body(){
        DT_Mapbox_API::geocoder_scripts();
        require_once('portal-help-html.php');
    }

    /**
     * Register REST Endpoints
     * @link https://github.com/DiscipleTools/disciple-tools-theme/wiki/Site-to-Site-Link for outside of wordpress authentication
     */
    public function add_endpoints() {
        $namespace = $this->root . '/v1';
        register_rest_route(
            $namespace, '/'.$this->type, [
                [
                    'methods'  => "GET",
                    'callback' => [ $this, 'endpoint_get' ],
                    'permission_callback' => function( WP_REST_Request $request ){
                        $magic = new DT_Magic_URL( $this->root );
                        return $magic->verify_rest_endpoint_permissions_on_post( $request );
                    },
                ],
            ]
        );
        register_rest_route(
            $namespace, '/'.$this->type, [
                [
                    'methods'  => "POST",
                    'callback' => [ $this, 'update_record' ],
                    'permission_callback' => function( WP_REST_Request $request ){
                        $magic = new DT_Magic_URL( $this->root );
                        return $magic->verify_rest_endpoint_permissions_on_post( $request );
                    },
                ],
            ]
        );
    }

    public function endpoint_get( WP_REST_Request $request ) {
        $params = $request->get_params();
        if ( ! isset( $params['parts'], $params['action'] ) ) {
            return new WP_Error( __METHOD__, "Missing parameters", [ 'status' => 400 ] );
        }

        $tree = [];
        $title_list = [];
        $pre_tree = [];
        $post_id = $params["parts"]["post_id"];
        $list = DT_Posts::list_posts('groups', [
            'fields_to_return' => [  ],
            'coaches' => [ $post_id ]
        ], false );

        if ( ! empty( $list['posts'] ) ) {
            $coached_ids = array_flip( array_map( 'intval', array_column( $list['posts'], 'ID' ) ) );
            foreach( $list['posts'] as $p ) {
                if ( isset( $p['child_groups'] ) && ! empty( $p['child_groups'] ) ) {
                    foreach( $p['child_groups'] as $children ) {
                        if ( ! isset( $coached_ids[ (int) $children['ID'] ] ) ) {
                            continue;
                        }
                        $pre_tree[$children['ID']] = $p['ID'];
                    }
                }
                if (  empty( $p['parent_groups'] ) ) {
                    $pre_tree[$p['ID']] = null;
                }
                $title_list[$p['ID']] = $p['name'];
            }
            $tree = $this->parse_tree($pre_tree, $title_list);
        }

        if ( is_null( $tree) ) {
            $tree = [];
        }

        return [
            'parent_list' => $pre_tree,
            'title_list' => $title_list,
            'tree' => $tree
        ];
    }

    /**
     * @see https://stackoverflow.com/questions/2915748/convert-a-series-of-parent-child-relationships-into-a-hierarchical-tree
     *
     * @param $tree
     * @param null $root
     * @return array|null
     */
    public function parse_tree($tree, $title_list, $root = null) {
        $return = array();
        # Traverse the tree and search for direct children of the root
        foreach($tree as $child => $parent) {
            # A direct child is found
            if($parent == $root) {
                # Remove item from tree (we don't need to traverse this again)
                unset($tree[$child]);
                # Append the child into result array and parse its children
                $return[] = array(
                    'id' => $child,
                    'title' => $child,
                    'name' => $title_list[$child] ?? 'No Name',
                    'children' => $this->parse_tree($tree, $title_list, $child),
                    '__domenu_params' => []
                );
            }
        }
        return empty($return) ? null : $return;
    }


    /** Whether the portal contact coaches the group; only a plain string of digits is accepted. */
    private function _contact_coaches_group( $group_id, $contact_id ) {
        if ( ! is_scalar( $group_id ) || ! ctype_digit( (string) $group_id ) ) {
            return false;
        }
        $group_id = (int) $group_id;
        if ( $group_id <= 0 ) {
            return false;
        }
        $group = DT_Posts::get_post( 'groups', $group_id, true, false );
        if ( empty( $group ) || is_wp_error( $group ) || empty( $group['coaches'] ) ) {
            return false;
        }
        foreach ( $group['coaches'] as $coach ) {
            if ( (int) $coach['ID'] === (int) $contact_id ) {
                return true;
            }
        }
        return false;
    }

    public function update_record( WP_REST_Request $request ) {
        $params = $request->get_params();
        if ( ! isset( $params['parts'], $params['action'] ) ) {
            return new WP_Error( __METHOD__, "Missing parameters", [ 'status' => 400 ] );
        }
        $params = dt_recursive_sanitize_array( $params );

        $post_id = $params["parts"]["post_id"]; //has been verified in verify_rest_endpoint_permissions_on_post()
        $post = DT_Posts::get_post( $this->post_type, $post_id, true, false );

        $args = [];
        if ( !is_user_logged_in() ){
            $args["comment_author"] = $post['name'];
            wp_set_current_user( 0 );
            $current_user = wp_get_current_user();
            $current_user->add_cap( "create_contact" );
            $current_user->display_name = $post['name'];
        }

        switch( $params['action'] ) {
            case 'create_group':
                dt_write_log('create_group');

                $inc = $params['data']['inc'];
                $temp_id = $params['data']['temp_id'];
                $parent_id = $params['data']['parent_id'];



                $fields = [
                    "title" => $post['name'] . ' Group ' . $inc,
                    "group_status" => "active",
                    "group_type" => "church",
                    "coaches" => [
                        "values" => [
                            [ "value" => $post_id ]
                        ]
                    ],
                ];

                if ( 'domenu-0' !== $parent_id ) {
                    if ( ! $this->_contact_coaches_group( $parent_id, $post_id ) ) {
                        return new WP_Error( __METHOD__, 'Not authorized for this group', [ 'status' => 403 ] );
                    }
                    $fields["parent_groups"] = [
                        "values" => [
                            [ "value" => $parent_id ]
                        ]
                    ];
                }


                $new_post = DT_Posts::create_post('groups', $fields, true, false );
                if ( ! is_wp_error( $new_post ) ) {
                    return [
                        'id' => $new_post['ID'],
                        'title' => $new_post['name'],
                        'prev_parent' => $parent_id,
                        'temp_id' => $temp_id,
                        'post' => $new_post,
                        'post_fields' => DT_Posts::get_post_field_settings('groups', true, false )
                    ];
                }
                else {
                    dt_write_log($new_post);
                    return false;
                }

            case 'onItemRemoved':
                dt_write_log('onItemRemoved');
                if ( ! $this->_contact_coaches_group( $params['data']['id'] ?? 0, $params['parts']['post_id'] ) ) {
                    return new WP_Error( __METHOD__, 'Not authorized for this group', [ 'status' => 403 ] );
                }
                $deleted_post = Disciple_Tools_Posts::delete_post( 'groups', $params['data']['id'], false );
                if ( ! is_wp_error( $deleted_post ) ) {
                    return true;
                }
                else {
                    return false;
                }
            case 'onItemDrop':
                dt_write_log('onItemDrop');
                if( ! isset( $params['data']['new_parent'], $params['data']['self'], $params['data']['previous_parent'] ) ) {
                    dt_write_log('Defaults not found');
                    return false;
                }

                // 'domenu-0' (the UI root) is allowed as a parent.
                if ( ! $this->_contact_coaches_group( $params['data']['self'], $params['parts']['post_id'] ) ) {
                    return new WP_Error( __METHOD__, 'Not authorized for this group', [ 'status' => 403 ] );
                }
                foreach ( [ $params['data']['new_parent'], $params['data']['previous_parent'] ] as $drop_target ) {
                    if ( 'domenu-0' !== $drop_target && ! $this->_contact_coaches_group( $drop_target, $params['parts']['post_id'] ) ) {
                        return new WP_Error( __METHOD__, 'Not authorized for this group', [ 'status' => 403 ] );
                    }
                }

                global $wpdb;
                if ( 'domenu-0' !== $params['data']['previous_parent'] ) {
                    $wpdb->query( $wpdb->prepare(
                        "DELETE
                                FROM $wpdb->p2p
                                WHERE p2p_from = %s
                                  AND p2p_to = %s
                                  AND p2p_type = 'groups_to_groups'", $params['data']['self'], $params['data']['previous_parent'] ) );
                }
                // add parent child
                $wpdb->query( $wpdb->prepare(
                    "INSERT INTO $wpdb->p2p (p2p_from, p2p_to, p2p_type)
                            VALUES (%s, %s, 'groups_to_groups');
                    ", $params['data']['self'], $params['data']['new_parent'] ) );
                return true;

            case 'get_group':
                $id = $params['data']['id'] ?? 0;

                // custom permission check. Contact must be coaching group to retrieve group
                if ( ! $this->_contact_coaches_group( $id, $post_id ) ) {
                    return new WP_Error( __METHOD__, 'Not authorized for this group', [ 'status' => 403 ] );
                }

                $group = DT_Posts::get_post('groups', (int) $id, true, false );
                $group_fields = DT_Posts::get_post_field_settings('groups', true, false );
                return [
                    'post_fields' => $group_fields,
                    'post' => $group,
                ];

            case 'update_group_title':
                $post_id = $params['data']['post_id'];
                $new_value = $params['data']['new_value'];
                if ( ! $this->_contact_coaches_group( $post_id, $params['parts']['post_id'] ) ) {
                    return new WP_Error( __METHOD__, 'Not authorized for this group', [ 'status' => 403 ] );
                }

                return DT_Posts::update_post('groups', $post_id, [ 'title' => trim( $new_value ) ], false, false );

            case 'update_group_member_count':
                $post_id = $params['data']['post_id'];
                $new_value = $params['data']['new_value'];
                if ( ! $this->_contact_coaches_group( $post_id, $params['parts']['post_id'] ) ) {
                    return new WP_Error( __METHOD__, 'Not authorized for this group', [ 'status' => 403 ] );
                }

                return DT_Posts::update_post('groups', $post_id, [ 'member_count' => trim( $new_value ) ], false, false );

            case 'update_group_type':
                $post_id = $params['data']['post_id'];
                $new_value = $params['data']['new_value'];
                if ( ! $this->_contact_coaches_group( $post_id, $params['parts']['post_id'] ) ) {
                    return new WP_Error( __METHOD__, 'Not authorized for this group', [ 'status' => 403 ] );
                }

                return DT_Posts::update_post('groups', $post_id, [ 'group_type' => trim( $new_value ) ], false, false );

            case 'update_group_location':
                $post_id = $params['data']['post_id'];
                if ( ! $this->_contact_coaches_group( $post_id, $params['parts']['post_id'] ) ) {
                    return new WP_Error( __METHOD__, 'Not authorized for this group', [ 'status' => 403 ] );
                }
                if ( empty( $params['data']['location_data']['location_grid_meta'] ) || ! is_array( $params['data']['location_data']['location_grid_meta'] ) ) {
                    return new WP_Error( __METHOD__, 'Missing location_grid_meta', [ 'status' => 400 ] );
                }
                $location_data = [ 'location_grid_meta' => $params['data']['location_data']['location_grid_meta'] ];

                return DT_Posts::update_post('groups', (int) $post_id, $location_data, false, false );

            case 'delete_group_location':
                $post_id = $params['data']['post_id'];
                if ( ! $this->_contact_coaches_group( $post_id, $params['parts']['post_id'] ) ) {
                    return new WP_Error( __METHOD__, 'Not authorized for this group', [ 'status' => 403 ] );
                }
                delete_post_meta( $post_id, 'location_grid' );
                delete_post_meta( $post_id, 'location_grid_meta' );
                return Location_Grid_Meta::delete_location_grid_meta( $post_id, 'all', 0 );

        }
        return false;
    }
}
DT_Contact_Portal_Magic_Link::instance();
