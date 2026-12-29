<?php

/**
 * JSON_WEB_DATA
 * Manage web source data with mysql using http request
 *
 */
class json_web_data
{


    # Version. Important!
    static $version = "1.0.7"; // 21-05-2019


    /**
     * GET_DATA
     * Exec a remote connection and get remote data with options as JSON
     * @return object $rows_data
     */
    public static function get_data($request_options)
    {

        $start_time = microtime(1);

        $request_options = clone $request_options;

        $options = new stdClass();
        $options->JSON_TRIGGER_URL      = defined('JSON_TRIGGER_URL') ? JSON_TRIGGER_URL : null;
        $options->API_WEB_USER_CODE     = defined('API_WEB_USER_CODE') ? API_WEB_USER_CODE : null;
        $options->WEB_CURRENT_LANG_CODE = defined('WEB_CURRENT_LANG_CODE') ? WEB_CURRENT_LANG_CODE : null;
        foreach ($request_options as $key => $value) {
            if (property_exists($options, $key)) $options->$key = $value;
        }

        # Remove options last ad use as request specific var
        $lang = isset($request_options->lang) ? $request_options->lang : $options->WEB_CURRENT_LANG_CODE;

        # Remove options dedalo_get var and use as dir to url
        $api_dir = $request_options->dedalo_get;
        unset($request_options->dedalo_get);

        #
        # URL . JSON URL IN SERVER SIDE
        $url_base = $options->JSON_TRIGGER_URL . '' . $api_dir . '/';
        $fields   = array(
            "code"        => $options->API_WEB_USER_CODE,
            "db_name"    => WEB_DB,
            "options"    => json_encode($request_options, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), // rawurlencode JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        $fields_pairs = array();
        foreach ($fields as $key => $value) {
            $fields_pairs[] = $key . '=' . rawurlencode($value);
        }
        $fields_string = implode('&', $fields_pairs);
        $url = $url_base . '?' . $fields_string;


        #
        # CACHE
        # This API is read-only content (records/combi/thesaurus queries), so
        # identical requests (same url + fields) can be safely served from a
        # short-lived file cache instead of hitting the remote server again.
        $cache_enabled = defined('API_CACHE_ENABLED') ? API_CACHE_ENABLED : false;
        $cache_key      = null;
        if ($cache_enabled === true) {
            $cache_key  = sha1($url_base . '|' . $fields_string);
            $cached     = self::get_cache($cache_key);
            if ($cached !== false) {
                $cached->debug = isset($cached->debug) && is_object($cached->debug) ? $cached->debug : new stdClass();
                $cached->debug->total_time = round(microtime(1) - $start_time, 3);
                $cached->debug->from_cache = true;
                return (object)$cached;
            }
        }

        #
        # REQUEST CONTENT TO SERVER
        $request_helper = 'curl';    # curl | file_get_contents
        switch ($request_helper) {
            case 'curl':
                $dedalo_data_file     = self::file_get_contents_curl($url_base, $fields_pairs, $fields_string);
                break;
            case 'file_get_contents':
            default:
                $dedalo_data_file     = file_get_contents($url);
                break;
        }

        #
        # RECEIVED JSON DATA
        $dedalo_data = json_decode($dedalo_data_file, false, 512, JSON_UNESCAPED_UNICODE);

        if (!is_object($dedalo_data)) {
            if (is_string($dedalo_data)) {
                $info = "Error. " . $dedalo_data_file;
            } else {
                $info = "Error in response results. dedalo_data is not and object (verify your server json .htaccess file): " . print_r($dedalo_data_file, true);
            }
            $dedalo_data = new stdClass();
            $dedalo_data->result = array();
            if (SHOW_DEBUG === true) {
                $dedalo_data->debug = new stdClass();
                $dedalo_data->debug->info = $info;
            }
        } else if ($cache_enabled === true && $cache_key !== null) {
            # Only cache well-formed, successful responses
            self::set_cache($cache_key, $dedalo_data);
        }

        $dedalo_data->debug = isset($dedalo_data->debug) && is_object($dedalo_data->debug) ? $dedalo_data->debug : new stdClass();
        $dedalo_data->debug->total_time = round(microtime(1) - $start_time, 3);


        return (object)$dedalo_data;
    } //end get_data



    /**
     * GET_CACHE
     * Read a cached response if present and still within API_CACHE_TTL
     * @return object|false
     */
    private static function get_cache($cache_key)
    {

        $cache_file = API_CACHE_DIR . '/' . $cache_key . '.json';

        if (!file_exists($cache_file)) {
            return false;
        }

        $ttl = defined('API_CACHE_TTL') ? API_CACHE_TTL : 300;
        if ((time() - filemtime($cache_file)) > $ttl) {
            return false;
        }

        $raw = file_get_contents($cache_file);
        $data = json_decode($raw, false, 512, JSON_UNESCAPED_UNICODE);
        if (!is_object($data)) {
            return false;
        }

        return $data;
    } //end get_cache



    /**
     * SET_CACHE
     * Write a response to the file cache
     * @return bool
     */
    private static function set_cache($cache_key, $dedalo_data)
    {

        if (!is_dir(API_CACHE_DIR)) {
            @mkdir(API_CACHE_DIR, 0775, true);
        }
        if (!is_dir(API_CACHE_DIR) || !is_writable(API_CACHE_DIR)) {
            return false;
        }

        $cache_file = API_CACHE_DIR . '/' . $cache_key . '.json';
        $tmp_file     = $cache_file . '.' . getmypid() . '.tmp';

        # Write to a temp file then rename (atomic) to avoid readers seeing a
        # partially written cache file under concurrent requests
        if (file_put_contents($tmp_file, json_encode($dedalo_data, JSON_UNESCAPED_UNICODE)) === false) {
            return false;
        }
        return rename($tmp_file, $cache_file);
    } //end set_cache



    /**
     * FILE_GET_CONTENTS_CURL
     */
    public static function file_get_contents_curl($url, $ar_fields, $fields_string)
    {

        // open connection
        $ch = curl_init();

        //set the url, number of POST vars, POST data
        curl_setopt($ch, CURLOPT_URL, $url); // Like http://domain.com/get-post.php
        curl_setopt($ch, CURLOPT_POST, count($ar_fields));
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fields_string);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);

        # Timeouts. Without these a slow/unreachable remote API hangs the
        # whole page request (default is no limit)
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, defined('API_CURL_CONNECT_TIMEOUT') ? API_CURL_CONNECT_TIMEOUT : 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, defined('API_CURL_TIMEOUT') ? API_CURL_TIMEOUT : 15);

        # Session managements
        $cookie_path = session_save_path() . '/web_api_cookie';
        curl_setopt($ch, CURLOPT_COOKIESESSION, true);
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookie_path);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookie_path);

        # Avoid verify SSL certificates (very slow)
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

        //execute post
        $result = curl_exec($ch);

        return $result;
    } //end file_get_contents_curl



}//end json_web_data
