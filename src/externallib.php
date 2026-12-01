<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * This plugin is an interface for filter_recitautolink
 *
 * @package    tool_htmlbootstrapeditor
 * @copyright  2019 RECIT
 * @license    {@link http://www.gnu.org/licenses/gpl-3.0.html} GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die;

require_once("$CFG->libdir/externallib.php");
require_once("$CFG->libdir/filelib.php");

class tool_htmlbootstrapeditor_external extends external_api {
    
    //
    public static function get_template_list_parameters() {
        return new external_function_parameters(array(
            'type' => new external_value(PARAM_TEXT, 'tpl type', VALUE_DEFAULT, ''),
        ));
    }

    public static function get_template_list_returns() {
        return new external_multiple_structure(
                    new external_single_structure(
                        array(
                            'id' => new external_value(PARAM_INT, 'tpl id'),
                            'type' => new external_value(PARAM_TEXT, 'tpl type'),
                            'name' => new external_value(PARAM_TEXT, 'tpl name'),
                            'htmlstr' => new external_value(PARAM_RAW, 'tpl name'),
                            'img' => new external_value(PARAM_RAW, 'img'),
                            'userid' => new external_value(PARAM_INT, 'user'),
                        )
                    ), VALUE_DEFAULT, array()
                );
    }

    public static function get_template_list($type = null) {
        global $DB, $USER;

        $params = self::validate_parameters(
            self::get_template_list_parameters(), array('type' => $type));

        $context = context_system::instance();
        self::validate_context($context);

        $rst = $DB->get_records('tool_htmlbootstrapeditor_tpl', array('userid' => $USER->id), 'name');

        $result = array();
        foreach ($rst as $obj){
            $result[] = $obj;
        }
        
        return $result;
    }
    
    public static function save_template_parameters() {
        return new external_function_parameters(array(
            'type' => new external_value(PARAM_RAW, 'tpl type'),
            'name' => new external_value(PARAM_RAW, 'tpl name'),
            'htmlstr' => new external_value(PARAM_RAW, 'tpl html'),
            'img' => new external_value(PARAM_RAW, 'img'),
        ));
    }
    
    public static function save_template_returns() {
        return
            new external_single_structure(
                array(
                    'success' => new external_value(PARAM_BOOL, 'success'),
                )
            );
    }

    public static function save_template($type, $name, $htmlstr, $img) {
        global $DB, $USER;
        $params = self::validate_parameters(
                        self::save_template_parameters(),
                        array('type' => $type, 'name' => $name, 'htmlstr' => $htmlstr, 'img' => $img));

        $context = context_system::instance();
        self::validate_context($context);
        
        $DB->insert_record('tool_htmlbootstrapeditor_tpl', array('name' => $params['name'], 'type' => $params['type'], 'userid' => $USER->id, 'htmlstr' => $params['htmlstr'], 'img' => $params['img']));
        return array('success' => true);
    }
    
    public static function import_templates_parameters() {
        return new external_function_parameters(array(
            'fileContent' => new external_value(PARAM_RAW, 'tpl'),
        ));
    }
    
    public static function import_templates_returns() {
        return
            new external_single_structure(
                array(
                    'success' => new external_value(PARAM_BOOL, 'success'),
                )
            );
    }

    public static function import_templates($fileContent) {
        global $DB, $USER;

        $params = self::validate_parameters(
                        self::import_templates_parameters(),
                        array('fileContent' => $fileContent));

        $context = context_system::instance();
        self::validate_context($context);

        $fileContent = json_decode($params['fileContent']);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new invalid_parameter_exception('Invalid JSON: ' . json_last_error_msg());
        }

        if (!is_array($fileContent)) {
            if (!is_object($fileContent)) {
                throw new invalid_parameter_exception('JSON must be an object or array of objects');
            }
            $fileContent = array($fileContent);
        }

        foreach ($fileContent as $item) {
            if (!is_object($item)) {
                throw new invalid_parameter_exception('Each template entry must be a JSON object');
            }

            // Normalise case: JSON parsers on some clients lowercase all keys.
            if (!isset($item->htmlStr) && isset($item->htmlstr)) {
                $item->htmlStr = $item->htmlstr;
            }

            if (!isset($item->name) || !isset($item->type) || !isset($item->htmlStr) || !isset($item->img)) {
                throw new invalid_parameter_exception('Template entry is missing required fields (name, type, htmlStr, img)');
            }

            $DB->insert_record('tool_htmlbootstrapeditor_tpl', array(
                'name'    => clean_param($item->name, PARAM_TEXT),
                'type'    => clean_param($item->type, PARAM_TEXT),
                'userid'  => $USER->id,
                'htmlstr' => $item->htmlStr,
                'img'     => $item->img,
            ));
        }
        return array('success' => true);
    }
    
    public static function delete_template_parameters() {
        return new external_function_parameters(array(
            'id' => new external_value(PARAM_INT, 'tpl id'),
        ));
    }
    
    public static function delete_template_returns() {
        return
            new external_single_structure(
                array(
                    'success' => new external_value(PARAM_BOOL, 'success'),
                )
            );
    }

    public static function delete_template($id) {
        global $DB, $USER;

        $params = self::validate_parameters(self::delete_template_parameters(), [
            'id' => $id
        ]);

        $context = context_system::instance();
        self::validate_context($context);

        $DB->delete_records('tool_htmlbootstrapeditor_tpl', array('id' => $params['id'], 'userid' => $USER->id));//Pass userid so user can only delete their own templates
        return array('success' => true);
    }
/**
     * Parameters for searching Pixabay photos.
     *
     * @return external_function_parameters
     */
    public static function search_pixabay_parameters() {
        return new external_function_parameters([
            'query' => new external_value(PARAM_TEXT, 'Search query', VALUE_DEFAULT, ''),
            'per_page' => new external_value(PARAM_INT, 'Results per page', VALUE_DEFAULT, 20),
            'page' => new external_value(PARAM_INT, 'Page number', VALUE_DEFAULT, 1),
            'category' => new external_value(PARAM_TEXT, 'Pixabay category', VALUE_DEFAULT, ''),
        ]);
    }

    /**
     * Return structure matching what the JS frontend expects.
     *
     * @return external_single_structure
     */
    public static function search_pixabay_returns() {
        return new external_single_structure([
            'total' => new external_value(PARAM_INT, 'Total matching hits', VALUE_DEFAULT, 0),
            'hits' => new external_multiple_structure(
                new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'Photo ID', VALUE_DEFAULT, 0),
                    'pageURL' => new external_value(PARAM_RAW, 'Pixabay page URL', VALUE_DEFAULT, ''),
                    'type' => new external_value(PARAM_TEXT, 'Media type', VALUE_DEFAULT, 'photo'),
                    'tags' => new external_value(PARAM_TEXT, 'Tags', VALUE_DEFAULT, ''),
                    'previewURL' => new external_value(PARAM_RAW, 'Preview thumbnail URL', VALUE_DEFAULT, ''),
                    'previewWidth' => new external_value(PARAM_INT, 'Preview width', VALUE_DEFAULT, 0),
                    'previewHeight' => new external_value(PARAM_INT, 'Preview height', VALUE_DEFAULT, 0),
                    'webformatURL' => new external_value(PARAM_RAW, 'Web format URL', VALUE_DEFAULT, ''),
                    'webformatWidth' => new external_value(PARAM_INT, 'Web format width', VALUE_DEFAULT, 0),
                    'webformatHeight' => new external_value(PARAM_INT, 'Web format height', VALUE_DEFAULT, 0),
                    'largeImageURL' => new external_value(PARAM_RAW, 'Large image URL', VALUE_DEFAULT, ''),
                    'imageWidth' => new external_value(PARAM_INT, 'Full image width', VALUE_DEFAULT, 0),
                    'imageHeight' => new external_value(PARAM_INT, 'Full image height', VALUE_DEFAULT, 0),
                    'user' => new external_value(PARAM_TEXT, 'Photographer username', VALUE_DEFAULT, ''),
                    'userImageURL' => new external_value(PARAM_RAW, 'Photographer avatar URL', VALUE_DEFAULT, ''),
                ], 'Pixabay hit', VALUE_OPTIONAL),
                'Hits list',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Query Pixabay API server-side using the stored plugin API key.
     *
     * @param string $q
     * @param int $per_page
     * @param int $page
     * @param string $category
     * @return array
     */
    public static function search_pixabay($q = '', $per_page = 20, $page = 1, $category = '') {
        $params = self::validate_parameters(self::search_pixabay_parameters(), [
            'query' => $q,
            'per_page' => $per_page,
            'page' => $page,
            'category' => $category,
        ]);

        $context = context_system::instance();
        self::validate_context($context);

        $apikey = get_config('tool_htmlbootstrapeditor', 'pixabaykey');
        if (empty($apikey)) {
            return [
                'total' => 0,
                'hits' => [],
            ];
        }

        $queryparams = [
            'username' => 'mjweaver01',
            'key' => $apikey,
            'query' => $params['query'],
            'per_page' => $params['per_page'],
            'page' => $params['page'],
            'image_type' => 'photo',
        ];
        if (!empty($params['category'])) {
            $queryparams['category'] = $params['category'];
        }

        $url = 'https://pixabay.com/api/?' . http_build_query($queryparams, '', '&', PHP_QUERY_RFC3986);

        $curl = new curl();
        $raw = $curl->get($url);
        $data = json_decode($raw, true);

        if (!is_array($data) || empty($data['hits']) || !is_array($data['hits'])) {
            return [
                'total' => 0,
                'hits' => [],
            ];
        }

        $hits = [];
        foreach ($data['hits'] as $hit) {
            if (!is_array($hit)) {
                continue;
            }
            $hits[] = [
                'id' => (int)($hit['id'] ?? 0),
                'pageURL' => (string)($hit['pageURL'] ?? ''),
                'type' => (string)($hit['type'] ?? 'photo'),
                'tags' => (string)($hit['tags'] ?? ''),
                'previewURL' => (string)($hit['previewURL'] ?? ''),
                'previewWidth' => (int)($hit['previewWidth'] ?? 0),
                'previewHeight' => (int)($hit['previewHeight'] ?? 0),
                'webformatURL' => (string)($hit['webformatURL'] ?? ''),
                'webformatWidth' => (int)($hit['webformatWidth'] ?? 0),
                'webformatHeight' => (int)($hit['webformatHeight'] ?? 0),
                'largeImageURL' => (string)($hit['largeImageURL'] ?? ''),
                'imageWidth' => (int)($hit['imageWidth'] ?? 0),
                'imageHeight' => (int)($hit['imageHeight'] ?? 0),
                'user' => (string)($hit['user'] ?? ''),
                'userImageURL' => (string)($hit['userImageURL'] ?? ''),
            ];
        }

        return [
            'total' => (int)($data['totalHits'] ?? $data['total'] ?? count($hits)),
            'hits' => $hits,
        ];
    }

}
