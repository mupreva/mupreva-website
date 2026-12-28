<?php

/**
 * COMMON
 *
 *
 */
class common
{


    # Version. Important!
    static $version = "1.0.4"; // 21-02-2021



    /**
     * TRIGGER_MANAGER
     * @param php://input
     * @return object $response
     */
    public static function trigger_manager($request_options = false)
    {

        $options = new stdClass();
        $options->test_login = false;

        # Set JSON headers for all responses
        header('Content-Type: application/json');

        # JSON_DATA
        # javascript common.get_json_data sends a stringify JSON object
        # this object is get here and decoded with all AJAX request vars
        $str_json = file_get_contents('php://input');
        if (!$json_data = json_decode($str_json)) {
            $response = new stdClass();
            $response->result     = false;
            $response->msg         = "Error on read php://input data";
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit();
        }

        # MODE Verify
        if (empty($json_data->mode)) exit(json_encode("<span class='error'> Trigger: Error Need mode..</span>", JSON_UNESCAPED_UNICODE));

        # CALL FUNCTION
        if (function_exists($json_data->mode)) {
            $response = (object)call_user_func($json_data->mode, $json_data);
            if (SHOW_DEBUG === true) {
                echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            } else {
                echo json_encode($response, JSON_UNESCAPED_UNICODE);
            }
        } else {
            $response = new stdClass();
            $response->result     = false;
            $response->msg         = 'Error. Request failed.' . $json_data->mode . ' not exists';
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
        }
    } //end trigger_manager



    /**
     * SETVARDATA
     * @param string $name
     * @param object $data_obj
     */
    public static function setVarData($name, $data_obj, $default = false)
    {

        if ($name === 'name') throw new Exception("Error Processing Request [setVarData]: Name 'name' is invalid", 1);

        $$name = $default;
        if (isset($data_obj->{$name})) $$name = $data_obj->{$name};

        if (isset($$name))
            return $$name;

        return false;
    } //end setVar



    /**
     * SETVAR
     */
    public static function setVar($name, $default = false)
    {

        $$name = $default;
        if (isset($_REQUEST["$name"])) {

            $$name = $_REQUEST["$name"];
        } else if (isset($GLOBALS["$name"])) {

            $$name = $GLOBALS["$name"];
        }

        $$name = common::safe_xss($$name);

        return $$name;
    } //end setVar



    /**
     * SAFE_XSS
     * @return mixed $value
     */
    public static function safe_xss($value)
    {

        if (is_string($value)) {
            $value = strip_tags($value, '<br><strong><em>');
            $value = htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }

        return $value;
    } //end safe_xss



    /**
     * GENERATE_URL
     * @return
     */
    public static function generate_url($string)
    {

        return urlencode($string);
    } //end generate_url



    /**
     * VALIDATE_AREA_NAME
     * @return bool
     */
    public static function validate_area_name($area_name)
    {
        if (
            !is_string($area_name) ||
            strlen($area_name) > 255 ||
            !mb_check_encoding($area_name, 'UTF-8') ||
            // control chars and chars used to inject html, js, sql or shell code
            preg_match('/[\x00-\x1F\x7F;,<>"`\\\\{}$]/', $area_name) ||
            // path traversal
            preg_match('/(^|\/)\.\.(\/|$)/', $area_name)
        ) {
            return false;
        } else {
            return true;
        }
    } //end validate_area_name



    /**
     * GET_BASE_LINKS
     * @return string $base_links
     */
    public static function get_base_links()
    {

        $url_path  = pathinfo($_SERVER['PHP_SELF'], PATHINFO_DIRNAME);
        $ar_path   = explode('/', $url_path);
        $base_path = $ar_path[1];
        $base_links = '/' . $base_path . '/';

        return $base_links;
    } //end get_base_links


    /**
     * GET_CLIENT_IP
     * Function to get the client IP address
     */
    public static function get_client_ip()
    {
        $ipaddress = '';
        if (isset($_SERVER['HTTP_CLIENT_IP']))
            $ipaddress = $_SERVER['HTTP_CLIENT_IP'];
        else if (isset($_SERVER['HTTP_X_FORWARDED_FOR']))
            $ipaddress = $_SERVER['HTTP_X_FORWARDED_FOR'];
        else if (isset($_SERVER['HTTP_X_FORWARDED']))
            $ipaddress = $_SERVER['HTTP_X_FORWARDED'];
        else if (isset($_SERVER['HTTP_FORWARDED_FOR']))
            $ipaddress = $_SERVER['HTTP_FORWARDED_FOR'];
        else if (isset($_SERVER['HTTP_FORWARDED']))
            $ipaddress = $_SERVER['HTTP_FORWARDED'];
        else if (isset($_SERVER['REMOTE_ADDR']))
            $ipaddress = $_SERVER['REMOTE_ADDR'];
        else
            $ipaddress = 'UNKNOWN';

        return $ipaddress;
    } //end get_client_ip



} //end common



/**
 * DUMP
 * @param $val
 *	Value to show. Can be a string / array / object
 * @param $var_name
 *	Name of var received. Is optional
 * @param $expected
 *	Expected value for reference
 *
 * @return
 *	Nothing
 *	Only print (formatted as <pre>code</pre>) the info and value or dumped var
 */
function dump($val, $var_name = NULL, $arguments = array())
{

    $html = '';

    // Backtrace info of current execution
    $bt = debug_backtrace();

    $html .= " DUMP " . PHP_EOL . "  Caller: " . str_replace('DEDALO_ROOT', '', $bt[0]['file']);
    $html .= PHP_EOL . " Line: " . @$bt[0]['line'];

    # NIVEL 1

    # FUNCTION
    if (isset($bt[1]['function']))
        $html .= PHP_EOL . " Inside method: " . $bt[1]['function'];

    # VAR_NAME
    if (isset($var_name))
        $html .= PHP_EOL . " name: <strong>" . $var_name . "</strong>";

    # EXPECTED
    if (isset($expected))
        $html .= PHP_EOL . " val expected: <em> $expected </em>";

    # EXEC_TIME
    if (isset($start_time)) {
        $html .= PHP_EOL . " exec_time: <em> " . exec_time($start_time) . " </em>";
    }

    # arguments (optional)
    if (isset($arguments) && is_array($arguments)) foreach ($arguments as $key => $value) {
        $html .= PHP_EOL . " $key: <em> $value </em>";
    }

    # VALUE
    $value_html = '';
    $html .= PHP_EOL . " value: ";
    switch (true) {
        case is_array($val):
            $value_html .= print_r($val, true);
            break;
        case is_object($val):
            $value_html .= print_r($val, true);
            break;
        default:
            if (is_string($val) && $val != strip_tags($val)) {
                $val = htmlspecialchars($val);
            }
            $value_html .= var_export($val, true);
            break;
    }

    $html .= trim($value_html);

    # TYPE
    $html .= PHP_EOL . " type: " . gettype($val) . "";


    # NIVEL 2

    # CALLER FUNCTION
    if (isset($bt[2]) && isset($bt[2]['file'])) {
        $html .= PHP_EOL . " Caller2: ";
        $html .= " " . print_r($bt[2]['file'], true);
        $html .= PHP_EOL . " Function: " . print_r($bt[2]['function'], true);
        $html .= " [Line: " . print_r($bt[2]['line'], true) . "]";
    }


    # PRINT
    if (SHOW_DEBUG === true) {

        $str_json = file_get_contents('php://input');

        if (!$str_json) {
            // not exists call php://input
            print wrap_pre($html);
        }
    }

    # CONSOLE ERROR LOG ALWAYS
    error_log(PHP_EOL . '-->' . $html);

    return trim($html);
} //end dump



function debug_log($info, $level = 'DEBUG')
{
    if (!SHOW_DEBUG) return false;
    /* level ref
	const DEBUG 	= 100;
	const INFO 		= 75;
	const NOTICE 	= 50;
	const WARNING 	= 25;
	const ERROR 	= 10;
	const CRITICAL 	= 5;
	*/

    $msg = "DEBUG_LOG [" . $level . "] $info";
    error_log($msg);
} //end debug_log



/**
 * WRAP_PRE
 */
function wrap_pre($string, $add_header_html = true)
{
    $html = '';
    #$html .= "\n<html xmlns=\"http://www.w3.org/1999/xhtml\" ><body>";
    if ($add_header_html) {
        $html .= '<!DOCTYPE html>';
        $html .= '<html lang="en">';
        $html .= '<head>';
        $html .= '<meta charset="utf-8">';
        $html .= '</head><body>';
    }
    $style = 'tab-size:2;white-space:pre-wrap;overflow:auto;min-width:500px;font-family:monospace;color:#4B5D5E;font-size:0.8em;background-color:rgb(201, 212, 241);border-radius:5px;padding:10px;position:relative;z-index:1';
    $html .= "<pre class=\"dump\" style=\"$style\">";
    $html .= "<div class=\"icon_warning\"></div>";
    $html .= stripslashes($string);
    $html .= "</pre>";
    if ($add_header_html) {
        $html .= '</body></html>';
    }
    return $html;
} //end wrap_pre



/**
 * EXEC_TIME_UNIT
 */
function exec_time_unit($start, $unit = 'ms', $round = 3)
{
    $end = start_time();
    $total = $end - $start;
    if ($unit === 'ms') {
        $total = $total * 1000;
    } else if ($unit === 'sec') {
        $total = $total;
    }
    return round($total, 3);
} //end exec_time_unit



/**
 * START_TIME
 */
function start_time()
{
    $mtime = explode(' ', microtime());
    return $mtime[1] + $mtime[0];
} //end start_time



/**
 * TO_STRING
 */
function to_string($var = null)
{
    if ($var === null) return $var;

    if (is_string($var) && (strpos($var, '{') === 0 || strpos($var, '[') === 0)) {
        $var = json_decode($var);
    }

    if (is_array($var)) {
        if (is_string(current($var)) || is_numeric(current($var))) {
            return implode('|', $var);
        } else if (is_object(current($var))) {
            foreach ($var as $obj) {
                $ar_ob[] = $obj;
            }
            return print_r($ar_ob, true);
        } else if (empty($var)) {
            return 'Array(empty)';
        }
        return print_r($var, true);
    } else if (is_object($var)) {
        $var = json_encode($var);
        $var = json_decode($var);
        return '<pre>' . print_r($var, true) . '</pre>';
    } else if (is_bool($var)) {
        $var = (int)$var;
    }
    return "$var";
} //end to_string



/**
 * LANG2ISO3
 */
function lang2iso3($lang)
{

    # Test if is already in dedalo format like 'lg-cat', 'lg-fra', etc. If true, return self term
    preg_match("/lg-[a-z]{3}/", $lang, $output_array);
    if (!empty($output_array[0])) return $output_array[0];

    switch ($lang) {

        case 'esp':
        case 'espn':
        case 'spa':
        case 'es':
            $lang_iso3 = 'lg-spa';
            break;

        case 'cat':
        case 'ca':
        case 'vlca':
            $lang_iso3 = 'lg-vlca';
            break;

        case 'eng':
        case 'en':
            $lang_iso3 = 'lg-eng';
            break;

        case 'fra':
        case 'fr':
            $lang_iso3 = 'lg-fra';
            break;

        case 'de':
            $lang_iso3 = 'lg-deu';
            break;

        case 'it':
            $lang_iso3 = 'lg-ita';
            break;

        case 'el':
            $lang_iso3 = 'lg-ell';
            break;

        default:
            $lang_iso3 = WEB_DEFAULT_LANG_CODE;
    }

    return $lang_iso3;
} //end lang2iso3



/**
 * ENCODEURICOMPONENT
 */
function encodeURIComponent($str)
{
    $revert = array('%21' => '!', '%2A' => '*', '%27' => "'", '%28' => '(', '%29' => ')');
    return strtr(rawurlencode($str), $revert);
}



/**
 * ARRAY_FIND
 * Polyfill for PHP < 8.4. Since PHP 8.4 the native function is used
 * Returns the first element for which the callback returns true, or null
 */
if (!function_exists('array_find')) {
    function array_find(array $array, callable $callback): mixed
    {
        foreach ($array as $key => $value) {
            if ($callback($value, $key)) {
                return $value;
            }
        }

        return null;
    }
}



function parseAreaName($area_name) {
    $param = null;
    $url = $area_name;

    // Divideix per /
    $parts = explode('/', $area_name);

    if (count($parts) > 1) {
        $last_part = end($parts);

        // Si l’últim element és numèric o té format del tipus "ubication1_145"
        if (preg_match('/^\d+$/', $last_part) || preg_match('/^[a-zA-Z]+\d+_\d+$/', $last_part)) {
            $param = $last_part;
            array_pop($parts); // Elimina l’últim element
            $url = implode('/', $parts);
        }
    }

    return [
        'url' => $url,
        'param' => $param
    ];
}
