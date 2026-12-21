<?php
//http://localhost/mapbender_trunk/plugins/mb_downloadFeedClient.php
require_once dirname(__FILE__) . "/../../core/globalSettings.php";
require_once dirname(__FILE__) . "/../classes/class_user.php";
if (isset($_REQUEST['url']) & $_REQUEST['url'] != "") {
        //validate
        $testMatch = $_REQUEST["url"];
        if (preg_match('#^(http|https):\/\/#i', $testMatch) && filter_var($testMatch, FILTER_VALIDATE_URL)) {
                        $testMatch = htmlspecialchars($testMatch, ENT_QUOTES);
                        $url = urldecode($testMatch);
        } else {
                echo 'Parameter <b>url</b> is not a valid url.<br/>';
                die();
        }
        $testMatch = NULL;
}
//TODO: languageCode support
//languageCode: de, en, fr
//get language parameter out of mapbender session if it is set else set default language to de_DE
$sessionLang = Mapbender::session()->get("mb_lang");
if (isset($sessionLang) && ($sessionLang!='')) {
        $e = new mb_notice("mod_showMetadata.php: language found in session: ".$sessionLang);
        $language = $sessionLang;
        $langCode = explode("_", $language);
        $langCode = $langCode[0]; # Hopefully de or s.th. else
        $languageCode = $langCode; #overwrite the GET Parameter with the SESSION information
}
if (isset($_REQUEST["languageCode"]) & $_REQUEST["languageCode"] != "") {
        //validate to csv integer list
        $testMatch = $_REQUEST["languageCode"];
        if (!($testMatch == 'de' or $testMatch == 'fr' or $testMatch == 'en')){
                //echo 'languageCode: <b>'.$testMatch.'</b> is not valid.<br/>';
                echo 'Parameter <b>languageCode</b> is not valid (de,fr,en).<br/>';
                die();
        }
        $languageCode = $testMatch;
        $testMatch = NULL;
}
$localeObj->setCurrentLocale($languageCode);
?>
<!DOCTYPE html>
<html>
<head>
<title><?php echo _mb("INSPIRE ATOM Feed Client");?></title>
<meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0;">
<meta http-equiv="X-UA-Compatible" content="IE=edge" />
<meta name="description" content="INSPIRE ATOM Feed Client" xml:lang="en" />
<meta name="keywords" content="INSPIRE SDI GDI Download" xml:lang="en" />
<meta http-equiv="cache-control" content="no-cache" />
<meta http-equiv="pragma" content="no-cache" />
<meta http-equiv="expires" content="0" />
<meta http-equiv="content-language" content="en" />
<meta http-equiv="content-style-type" content="text/css" />
<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<link rel="stylesheet" href="../extensions/OpenLayers-2.13.1/theme/default/style.css" type="text/css" />
<style type="text/css">


.olControlTextButtonPanel.vpanel {
        top: 8px;
        right: 8px;
        left: auto;
}

a { cursor: pointer; }

.squareItemInactive:after,
.squareItemActive:after {
                content:url("../extensions/OpenLayers-2.13.1/img/select.png");
}

.navigateItemInactive:after,
.navigateItemActive:after {
    content: url("../extensions/OpenLayers-2.13.1/img/move.png");
}
body {max-width: 921px; margin: 10px auto; padding: 0 10px; font-size: 13px; line-height: 1.5; font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #222;}
.client-header {display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; margin-bottom: 12px; background: #f5f7fa; border: 1px solid #ddd; border-radius: 4px;}
.client-title {font-size: 15px; font-weight: 600; display: flex; align-items: center; gap: 6px;}
.client-user {font-size: 12px; color: #555;}
.nav-tabs {display: flex; list-style: none; padding: 0; margin: 0; border-bottom: 1px solid #ddd; gap: 4px;}
.nav-tabs li a {display: block; padding: 8px 14px; text-decoration: none; color: #444; border: 1px solid transparent; border-radius: 4px 4px 0 0;}
.nav-tabs li.active a {background-color: #f8f8f8; border-color: #ddd #ddd #f8f8f8; color: #000; font-weight: 600; margin-bottom: -1px;}
.tab-pane {display: none;}
.tab-pane.active {display: block;}
#dataset_select, #dataset_representation_select {width: 100%; padding: 6px 8px; border: 1px solid #ccc; border-radius: 4px; background: #fff;}
#search_field {position: relative; margin-bottom: 8px;}
#json-autocomplete-gazetteer {display: flex; align-items: center; gap: 6px; margin: 0;}
#geographicName {padding: 5px 8px; border: 1px solid #ccc; border-radius: 4px;}
.gaz-suggestions {position: absolute; left: 0; top: 100%; z-index: 2000; background: #fff; border: 1px solid #ccc; border-radius: 4px; list-style: none; margin: 2px 0 0; padding: 0; max-height: 220px; overflow-y: auto; min-width: 300px; box-shadow: 0 2px 6px rgba(0,0,0,0.12);}
.gaz-suggestions li {padding: 6px 10px; cursor: pointer;}
.gaz-suggestions li:hover {background: #eef3f9;}
div, p a {overflow-wrap:break-word;word-wrap: break-word;}
div.olControlZoom{left:12px}
.olControlPanPanel{margin-top:70px;left:9px;}
.olControlPanPanel div {background-image: url("../img/misc/pan-panel.png");background-color: rgba(0, 60, 136, 0.5);cursor: pointer;height: 18px;position: absolute;width: 18px;}
.olControlPanNorthItemInactive.olButton{border-top-right-radius: 4px;border-top-left-radius: 4px;background-position: 2px 1px;width:22px;height:22px;left: 6px;top: 0px;}
.olControlPanSouthItemInactive.olButton{border-bottom-right-radius: 4px;border-bottom-left-radius: 4px;background-position: 20px 3px;width:22px;height:22px;left: 6px;top: 46px;}
.olControlPanEastItemInactive.olButton{border-top-right-radius: 4px;border-bottom-right-radius: 4px;background-position: 21px 20px;width:22px;height:22px;left: 18px;top: 23px;}
.olControlPanWestItemInactive.olButton{border-top-left-radius: 4px;border-bottom-left-radius: 4px;background-position: 0px 20px;width:22px;height:22px;left: -5px;top: 23px;}
select, textarea {
  font: 0.9em Verdana, Arial, sans-serif;
}
.inspire_loading {
    -webkit-animation:spin 4s linear infinite;
    -moz-animation:spin 4s linear infinite;
    animation:spin 4s linear infinite;

}
@-moz-keyframes spin { 100% { -moz-transform: rotate(360deg); } }
@-webkit-keyframes spin { 100% { -webkit-transform: rotate(360deg); } }
@keyframes spin { 100% { -webkit-transform: rotate(360deg); transform:rotate(360deg); } }
select {max-width: 100%;}
#mapframe_dataset_list {
  position: absolut;
  top: 0;
  left: 0;
  width: 100%;
  max-width: 800px;
  margin-bottom:10px !important;
  height: calc(100vh - 300px);
  max-height: 600px;
  border: 1px solid #ccc;
}
#mapframe {
}

#mapframe_file_list {
  width: 100%;
  max-width: 800px;
  margin-bottom:10px !important;
  height: calc(100vh - 300px);
  max-height: 600px;
  border: 1px solid #ccc;
}
#dataset_info, #representations {
  background-color: #f8f8f8;
  border-bottom: 1px solid #ddd;
  border-bottom-left-radius: 4px;
  border-bottom-right-radius: 4px;
  border-left: 1px solid #ddd;
  border-right: 1px solid #ddd;
  padding: 10px;
}
</style>
<!--<script src="../extensions/OpenLayers-2.13.1/OpenLayers.mobile.js"></script>//TODO: bugs with control panels-->
<script src="../extensions/OpenLayers-2.13.1/OpenLayers.js"></script>
<script src="../javascripts/mb_downloadFeedClient.php"></script>
</head>
<body onload="init()">
<header class="client-header">
  <div class="client-title">
    <?php echo _mb("INSPIRE ATOM Feed Client");?>
    <img alt="INSPIRE symbol" src="../img/misc/inspire_eu_klein.png" title="INSPIRE">
    <img alt="European Union symbol" src="../img/misc/eu.png" title="<?php echo _mb("Implements European Standards");?>">
  </div>
  <div class="client-user"><?php echo ((integer)(Mapbender::session()->get("mb_user_id")) > 0) ? htmlspecialchars(Mapbender::session()->get("mb_user_name")) : "Guest";?></div>
</header>
<!-- Modal Meldungen TODO: maybe usefull for input dialog - service feed url?-->
<!--<div class="modal fade bs-example-modal-sm" tabindex="-1" role="dialog" aria-labelledby="title" id="parse_service_feed_modal">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      Load and parse ServiceFeed ...
    </div>
  </div>
</div>
<div class="modal fade bs-example-modal-sm" tabindex="-1" role="dialog" aria-labelledby="title" id="parse_dataset_feed_modal">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      Load and parse DatasetFeed ...
    </div>
  </div>
</div>-->
<div id="loading_image_service" style="display: none;"><p><img class="inspire_loading" src="../img/inspire_tr_36.png" style="margin-left: auto; margin-right: auto;"/><?php echo _mb("Loading Service Feed ...");?></p></div>
<!-- <button class="btn btn-primary" type="button" id="stop_parsing"><?php echo _mb("reset");?></button> TODO: check if it is possible to use it if some error orccurs or if it possible to interrupt a ajax call / timeout handling? -->
<div id="loading_image_dataset" style="display: none;"><p><img class="inspire_loading" src="../img/inspire_tr_36.png" style="margin-left: auto; margin-right: auto;"/><?php echo _mb("Loading Dataset Feed ...");?></p></div>
<input type="hidden" name="download_feed_url" id="download_feed_url" value="<?php echo isset($url) ? htmlspecialchars($url) : "";?>" />
<!-- Tabs-Navs -->
<ul class="nav nav-tabs" role="tablist" id="mytabs">
  <li role="presentation" class="active"><a href="#dataset_info" data-tab="dataset_info" role="tab" id="tab_header_datasets"><?php echo _mb("Datasets");?><span id="tab_header_number_datasets"></span></a></li>
  <li role="presentation"><a href="#representations" data-tab="representations" role="tab" id="tab_header_representations"><?php echo _mb("Representations");?><span id="tab_header_number_representations"></span></a></li>
</ul>
<!-- Tab-Inhalte -->
<div class="tab-content" style="height:100%">
  <div role="tabpanel" class="tab-pane active" id="dataset_info">
    <div style="z-index: 1200; margin:0 0 10px 0;" id="dataset_list">
        <div id="dataset_select"></div>
    </div>
    <div id="mapframe_dataset_list"></div>
    <div id="dataset_information">
      <p>
        <label for="dataset_title"><?php echo _mb("Dataset title");?>:</label>
        <p readonly="readonly" name="dataset_title" id="dataset_title"></p>
      </p>
      <p>
        <label for="dataset_abstract"><?php echo _mb("Dataset abstract");?>:</label>
        <p readonly="readonly" name="dataset_abstract" id="dataset_abstract"></p>
      </p>
      <p>
        <label for="resource_identifier"><?php echo _mb("Resource identifier (linkage to metadata)");?>:</label>
        <p readonly="readonly" id="dataset_identifier"></p>
      </p>
      <p>
        <label for="dataset_rights"><?php echo _mb("Rights");?>:</label>
        <p readonly="readonly" name="dataset_rights" id="dataset_rights"></p>
      </p>
      <p>
        <!--<label for="resource_identifier"><?php echo _mb("Resource identifier");?>:</label>-->
      </p>
    </div>
  </div>
  <div role="tabpanel" class="tab-pane" id="representations">
    <label for="capabilities_hybrid" id="label_capabilities_hybrid"><?php echo _mb("Capabilities (WFS-hybrid)");?>:</label>
    <div id="capabilities_hybrid"></div>
    <div id="representation_select" style="margin:10px 0;">
        <div style="z-index: 1000;" id="dataset_representation_list"></div>
    </div>
    <div id="representation_info">
      <p><?php echo _mb("Select to download dataset")." - "._mb("click on single orange box generate download link below map (if seen)!");?><span id="number_of_tiles"></span></p>
      <div id="search_field"></div>
      <div id="mapframe_file_list"></div>
      <!--<label for="section_list"><?php echo _mb("List of files");?>:</label>-->
      <div id="section_list"></div>
      <!--<select id="section_file_list" multiple='multiple'>-->
      <!--<input type="button" title="Download selected files" value="Download selection"/>-->
      <!--</fieldset>   -->
      <div id="dialog-modal" title="Download Link"></div>
      <div id="number_of_selected_tiles" title="Number of selected tiles"></div>
    </div>
  </div>
</div>
<div id="user_id" value="<?php echo Mapbender::session()->get("mb_user_id");?>" ></div>
<div id="user_name" value="<?php echo Mapbender::session()->get("mb_user_name");?>"></div>
<div id="user_email" value="<?php echo Mapbender::session()->get("mb_user_email");?>"></div>
<div id="django" value="<?php echo Mapbender::session()->get("django");?>"></div>
<div id="session_id" value="<?php echo session_id();?>"></div>
</body>
</html>
