<?php

// item


// css


// js
page::$js_ar_url[]    = __WEB_TEMPLATE_WEB__ . '/' . $cwd . '/js/biblio_row_fields' . JS_SUFFIX . '.js';


// viewerjs
page::$css_ar_url[] = __WEB_TEMPLATE_WEB__ . '/assets/lib/viewerjs/dist/viewer.css';
page::$js_ar_url[]    = __WEB_TEMPLATE_WEB__ . '/assets/lib/viewerjs/dist/viewer.js';


// area name
$area_name     = $_GET['area_name'];
$ar_parts     = explode('/', $area_name);

// section_id (is inside get var 'area_name' as '/min/36')
$section_id = isset($ar_parts[1])
    ? (int)$ar_parts[1]
    : null;

// table (from url path)
switch ($ar_parts[0]) {
    case 'img':
        $table = 'pictures';
        break;
    case 'cat':
        $table = 'objects';
        break;
    case 'imm':
        $table = 'immovables';
        break;
    case 'doc':
        $table = 'documents_catalog';
        break;
    case 'pub':
        $table = 'publications';
        break;
}

// page basic vars
$title        = $this->get_element_from_template_map('title', $template_map->{$mode});
$abstract    = $this->get_element_from_template_map('abstract', $template_map->{$mode});
$body        = $this->get_element_from_template_map('body', $template_map->{$mode});
$ar_image    = $this->get_element_from_template_map('image', $template_map->{$mode});

$this->closeButton = true;
// page_title fix
$this->page_title = $this->row->term;
//$this->page_description = $this->row->descripcion_relevante;


// visitor_comment
$menu_data = $this->data_combi[1]->result;
