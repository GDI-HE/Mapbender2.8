<?php
require_once dirname(__FILE__) . "/../../conf/atomFeedClient.conf";
//require_once dirname(__FILE__) . "/../../tools/wms_extent/extent_service.conf";
require_once dirname(__FILE__) . "/../../core/globalSettings.php";
?>

var mapframe_dataset_list, mapframe_file_list, datasetSelect, file_list, bboxDataset, bboxFiles, formats, sf;
var pendingFileListBounds = null;
var tiles = [];
var DlSet = {};
DlSet.urls = [];
DlSet.names = [];

function updateFormats() {
            var in_options = {
                'internalProjection': mapframe_dataset_list.baseLayer.projection,
                'externalProjection': new OpenLayers.Projection("EPSG:4326")
            };
            var out_options = {
                'internalProjection': mapframe_dataset_list.baseLayer.projection,
                'externalProjection': new OpenLayers.Projection("EPSG:900913")
            };
            var gmlOptions = {
                featureType: "feature",
                featureNS: "http://example.com/feature"
            };
            var gmlOptionsIn = OpenLayers.Util.extend(
                OpenLayers.Util.extend({}, gmlOptions),
                in_options
            );
            var gmlOptionsOut = OpenLayers.Util.extend(
                OpenLayers.Util.extend({}, gmlOptions),
                out_options
            );
            var kmlOptionsIn = OpenLayers.Util.extend(
                {extractStyles: true}, in_options);
            formats = {
              'in': {
                wkt: new OpenLayers.Format.WKT(in_options),
                geojson: new OpenLayers.Format.GeoJSON(in_options),
                georss: new OpenLayers.Format.GeoRSS(in_options),
                gml2: new OpenLayers.Format.GML.v2(gmlOptionsIn),
                gml3: new OpenLayers.Format.GML.v3(gmlOptionsIn),
                kml: new OpenLayers.Format.KML(kmlOptionsIn),
                atom: new OpenLayers.Format.Atom(in_options),
                gpx: new OpenLayers.Format.GPX(in_options)
              },
              'out': {
                wkt: new OpenLayers.Format.WKT(out_options),
                geojson: new OpenLayers.Format.GeoJSON(out_options),
                georss: new OpenLayers.Format.GeoRSS(out_options),
                gml2: new OpenLayers.Format.GML.v2(gmlOptionsOut),
                gml3: new OpenLayers.Format.GML.v3(gmlOptionsOut),
                kml: new OpenLayers.Format.KML(out_options),
                atom: new OpenLayers.Format.Atom(out_options),
                gpx: new OpenLayers.Format.GPX(out_options)
              }
	};
}

function showTab(tabId) {
	var links = document.querySelectorAll('#mytabs a[data-tab]');
	for (var i = 0; i < links.length; i++) {
		var isTarget = links[i].getAttribute('data-tab') === tabId;
		links[i].parentNode.classList.toggle('active', isTarget);
	}
	var panes = document.querySelectorAll('.tab-pane');
	for (var j = 0; j < panes.length; j++) {
		panes[j].classList.toggle('active', panes[j].id === tabId);
	}
	if (tabId === 'representations' && pendingFileListBounds) {
		mapframe_file_list.updateSize();
		var dsExtent = mapframe_dataset_list.getExtent();
		var useSameView = false;
		if (dsExtent && dsExtent.containsBounds(pendingFileListBounds)) {
			var widthRatio = pendingFileListBounds.getWidth() / dsExtent.getWidth();
			var heightRatio = pendingFileListBounds.getHeight() / dsExtent.getHeight();
			if (widthRatio >= 0.8 && heightRatio >= 0.8) {
				useSameView = true;
			} else if (mapframe_file_list.getZoomForExtent(pendingFileListBounds) === mapframe_dataset_list.getZoom()) {
				useSameView = true;
			}
		}
		if (useSameView) {
			mapframe_file_list.setCenter(mapframe_dataset_list.getCenter(), mapframe_dataset_list.getZoom());
		} else {
			mapframe_file_list.zoomToExtent(pendingFileListBounds);
		}
		pendingFileListBounds = null;
	}
}

function init(){
	//generate 2 Mapframes
	//add active class to dataset info before showing map, afterwords remove it!
	var datasetInfoEl = document.getElementById('dataset_info');
	var representationsEl = document.getElementById('representations');
	datasetInfoEl.classList.add('active');
	mapframe_dataset_list = new OpenLayers.Map('mapframe_dataset_list');
	datasetInfoEl.classList.remove('active');
	representationsEl.classList.add('active');
	mapframe_file_list = new OpenLayers.Map('mapframe_file_list');
	representationsEl.classList.remove('active');
	showTab('dataset_info');
	<?php echo "\n".$backgroundLayer_1."\n"?>
	<?php echo "\n".$backgroundLayer_2."\n"?>
	//var wms_osm = new OpenLayers.Layer.WMS( "OpenLayers WMS",
        //        "http://osm.omniscale.net/proxy/service?", {layers: 'osm'}, {singleTile: true});
	//var wms_osm = new OpenLayers.Layer.WMS( "OpenLayers WMS",
        //        "http://osm.omniscale.net/proxy/service?", {layers: 'osm'}, {singleTile: true});
	<?php echo "\n".$backgroundLayer_3."\n"?>
	<?php echo "\n".$backgroundLayer_4."\n"?>
	//Vector layer for the georss polygons of the service feed - maybe more than one
	bboxDataset = new OpenLayers.Layer.Vector("Dataset bounding boxes");
	//Vector layer for the georss polygons of one single data feed entry - maybe more than one if the dataset is tiled into different sections



	bboxFiles = new OpenLayers.Layer.Vector("File bounding boxes");
	mapframe_dataset_list.addLayers([<?php echo $addBackgroundLayerUpper; ?>]);
	mapframe_dataset_list.addLayers([bboxDataset]);
	mapframe_dataset_list.addControl(new OpenLayers.Control.MousePosition());
	mapframe_dataset_list.addControl(new OpenLayers.Control.PanPanel());
	mapframe_file_list.addLayers([<?php echo $addBackgroundLayerLower; ?>]);
	mapframe_file_list.addLayers([bboxFiles]);
	mapframe_file_list.addControl(new OpenLayers.Control.MousePosition());
	mapframe_file_list.addControl(new OpenLayers.Control.PanPanel());

	updateFormats();

  /*
* generate gazetteer search form
*/
var options = {
  id: "search_field",
  inputWidth: 300,
  searchEpsg: "4326",
  maxResults: 15,
  gazetteerUrl: "https://" + location.hostname + "/mapbender/geoportal/gaz_geom_mobile.php?",
  isGeonames: false,
  minLength: 3,
  delay: 3,
  drawCentrePoint: true,
  latLonZoomExtension: 0.1,
  zIndex: 100,
  gazetteerFrontImageOn: "../img/button_blue_red/gazetteer3_on.png"
}

var formContainer = document.createElement('form');
formContainer.id = 'json-autocomplete-gazetteer';
document.getElementById(options.id).appendChild(formContainer);
formContainer.addEventListener('submit', function(e) {
  e.preventDefault();
  return false;
});
if (options.isDraggable){
  //formContainer.draggable();//problem with print module
}
var symbolForInput = document.createElement('img');
symbolForInput.id = 'symboldForInputId';
symbolForInput.src = options.gazetteerFrontImageOn;
symbolForInput.title = '<?php echo "Geographic names";?>';
formContainer.appendChild(symbolForInput);
var inputAddress = document.createElement('input');
inputAddress.id = 'geographicName';
//default value
inputAddress.value = 'Search for addresses';
inputAddress.addEventListener('click', function() {
  if (inputAddress.value === 'Search for addresses') {
    inputAddress.value = '';
  }
});
inputAddress.style.width = options.inputWidth + 'px';
formContainer.appendChild(inputAddress);

var suggestionsList = document.createElement('ul');
suggestionsList.id = 'gaz_suggestions';
suggestionsList.className = 'gaz-suggestions';
suggestionsList.style.display = 'none';
formContainer.appendChild(suggestionsList);

var gazDebounceTimer = null;
inputAddress.addEventListener('input', function() {
  var term = inputAddress.value.trim();
  clearTimeout(gazDebounceTimer);
  if (term.length < options.minLength) {
    suggestionsList.innerHTML = '';
    suggestionsList.style.display = 'none';
    return;
  }
  gazDebounceTimer = setTimeout(function() {
    var params = new URLSearchParams({
      outputFormat: 'json',
      resultTarget: 'web',
      searchEPSG: options.searchEpsg,
      maxResults: options.maxResults,
      maxRows: options.maxResults,
      searchText: term,
      featureClass: 'P',
      style: 'full',
      name_startsWith: term
    });
    fetch(options.gazetteerUrl + params.toString())
      .then(function(res) { return res.json(); })
      .then(function(data) {
        suggestionsList.innerHTML = '';
        var items = (data && data.geonames) ? data.geonames : [];
        if (items.length === 0) {
          suggestionsList.style.display = 'none';
          return;
        }
        items.forEach(function(item) {
          var li = document.createElement('li');
          var label = options.isGeonames ? (item.name + " - " + item.fclName + " - " + item.countryName) : item.title;
          var minx = options.isGeonames ? (item.lng - options.latLonZoomExtension) : item.minx;
          var miny = options.isGeonames ? (item.lat - options.latLonZoomExtension) : item.miny;
          var maxx = options.isGeonames ? (item.lng + options.latLonZoomExtension) : item.maxx;
          var maxy = options.isGeonames ? (item.lat + options.latLonZoomExtension) : item.maxy;
          li.textContent = label;
          li.addEventListener('click', function() {
            inputAddress.value = label;
            suggestionsList.innerHTML = '';
            suggestionsList.style.display = 'none';
            var bounds = new OpenLayers.Bounds(minx, miny, maxx, maxy);
            mapframe_file_list.zoomToExtent(bounds);
          });
          suggestionsList.appendChild(li);
        });
        suggestionsList.style.display = 'block';
      })
      .catch(function() {
        suggestionsList.style.display = 'none';
      });
  }, 200);
});

document.addEventListener('click', function(e) {
  if (!formContainer.contains(e.target)) {
    suggestionsList.style.display = 'none';
  }
});
/*
* end of search form
*/


	try {
    		var django = document.getElementById("django").getAttribute("value");
	}
	catch(err) {
  		var django = false;
	}

    if (document.getElementById("user_id").getAttribute("value") == 2 || django != "true"){

      sf = new OpenLayers.Control.SelectFeature(bboxFiles);
      mapframe_file_list.addControl(sf);
      sf.activate();
    }else{
      var b1 = new OpenLayers.Control.Button({
        trigger: function() { sf.multi.deactivate();sf.square.activate();},
        displayClass: "square"
      });

      var b2 = new OpenLayers.Control.Button({
        trigger: function() { sf.multi.activate();sf.square.deactivate();},
        displayClass: "navigate"
      });

      var vpanel = new OpenLayers.Control.TextButtonPanel({
          //vertical: true,
          additionalClass: "vpanel"
      });
      vpanel.addControls([
          b1,b2
      ]);

      mapframe_file_list.addControl(vpanel);

      sf = {
    square: new OpenLayers.Control.SelectFeature(
        [bboxFiles],
        {
            clickout: false, toggle: false,
            multiple: false, hover: false,
            toggleKey: "ctrlKey", // ctrl key removes from selection
            multipleKey: "shiftKey", // shift key adds to selection
            onBeforeSelect: function(e) {
              //this should pretend the selection of mor than x features when using the async download option ;-), put $maxTiles = x; in atomfeedclient.conf
		    if (e.layer.selectedFeatures.length >= <?php if (isset($maxTiles)){ echo $maxTiles;}else{echo 20;} ?>) {
              	    //alert("Only <?php echo $maxTiles?> allowed per download");
              return false;
              }
              //console.log(e);

            },
            box: true
        }
    ),
    multi: new OpenLayers.Control.SelectFeature(
        [bboxFiles],
        {
          clickout: true, toggle: false,
          multiple: false, hover: false,
          toggleKey: "ctrlKey", // ctrl key removes from selection
          multipleKey: "shiftKey"//, // shift key adds to selection
        }
    )
};
mapframe_file_list.addControl(sf.multi);
mapframe_file_list.addControl(sf.square);
sf.multi.activate();

    }

	//initialize mapframes
	var feedUrlInput = document.getElementById('download_feed_url');
	if (!feedUrlInput || feedUrlInput.value === "") {
		mapframe_dataset_list.setCenter(new OpenLayers.LonLat(<?php echo $olCentreLon; ?>, <?php echo $olCentreLat; ?>), <?php echo $olScale; ?>);
		mapframe_file_list.setCenter(new OpenLayers.LonLat(<?php echo $olCentreLon; ?>, <?php echo $olCentreLat; ?>), <?php echo $olScale; ?>);
	}
	var tabLinks = document.querySelectorAll('#mytabs a[data-tab]');
	for (var t = 0; t < tabLinks.length; t++) {
		tabLinks[t].addEventListener('click', function(e) {
			e.preventDefault();
			showTab(this.getAttribute('data-tab'));
		});
	}
	resetForm();
	//start parsing when no empty string was found in input for url
	if (feedUrlInput && feedUrlInput.value != "") {
		resetForm();
		method =  "getServiceFeedObjectFromUrl";
        	data = feedUrlInput.value;
		//call server by ajax function
		callServer(data,method);
	}
	//don't show elements of dataset feed
	//
}

//central function to call server by ajax, result is a featureCollection which is generated by mapbenders server component
function callServer(data,method,id) {
	if (id === undefined) id = 0;
	//alert("ajax call begin");
	if (method == "getServiceFeedObjectFromUrl") {
		document.getElementById("loading_image_service").style.display = "block";
	}
	if (method == "getDatasetFeedObjectFromUrl") {
		document.getElementById("loading_image_dataset").style.display = "block";
	}
	fetch('../plugins/mb_downloadFeedServer.php', {
		method: 'POST',
		headers: {'Content-Type': 'application/x-www-form-urlencoded'},
		body: new URLSearchParams({url: data, method: method, id: id})
	})
	.then(function(response) {
		return response.json();
	})
	.then(function(result) {
		if (method == "getServiceFeedObjectFromUrl") {
			document.getElementById("loading_image_service").style.display = "none";
			//select tab
			showTab('dataset_info');
			//draw georss polygons from service feed
			drawMetadataPolygons(result);
			//show datasets in a dropdown list
			showDatasetList(result);
		}
		if (method == "getDatasetFeedObjectFromUrl") {
			//function to draw bboxes of single link to data tile and the corresponding list of tiles
			document.getElementById("loading_image_dataset").style.display = "none";
			showDatasetEntryList(result, id);
		}
	})
	.catch(function(err) {
		console.error(err);
		document.getElementById("loading_image_service").style.display = "none";
		document.getElementById("loading_image_dataset").style.display = "none";
		alert("No parseable content found");
	});
	return false;
}

function resetForm() {
	//reset form
	//don't show elements of dataset feed
	document.getElementById("representation_select").style.display = "none";
	document.getElementById("representation_info").style.display = "none";
	document.getElementById("dataset_information").style.display = "none";
	document.getElementById("capabilities_hybrid").style.display = "none";
	document.getElementById("label_capabilities_hybrid").style.display = "none";
	var labelDatasetSelect = document.getElementById("label_dataset_select");
	if (labelDatasetSelect) labelDatasetSelect.style.display = "none";
	//change size of outer fieldset
	var clientEl = document.getElementById("client");
	if (clientEl) clientEl.style.height = "450px";
	var dlList = document.getElementById("download_link_list");
	if (dlList) dlList.remove();
	var dlLink = document.getElementById("download_link");
	if (dlLink) dlLink.remove();
	document.getElementById("tab_header_number_datasets").textContent = "";
	document.getElementById("tab_header_number_representations").textContent = "";
	document.getElementById("number_of_tiles").textContent = "";
}

function showDatasetList(featureCollection,id) {
	resetForm();

	if (id === undefined) id = 0;
	if (featureCollection == null) {
		alert("No parseable content found");
		return false;
	}
	//remove old dataset select option
	var oldDatasetSelect = document.getElementById('dataset_select');
	if (oldDatasetSelect) oldDatasetSelect.remove();
	//delete identifier anchor
	var oldDatasetIdLink = document.getElementById('dataset_identifier_link');
	if (oldDatasetIdLink) oldDatasetIdLink.remove();
	//delete capabilities anchor
	var oldCapLink = document.getElementById('capabilities_link');
	if (oldCapLink) oldCapLink.remove();
	//delete old entries
	var datasetSelect = document.createElement('select');
	datasetSelect.id = 'dataset_select';
	document.getElementById('dataset_list').appendChild(datasetSelect);
	var selectOptions = "";
	//iterate over all single features which can be identified with the entries of the inspire service feed
	for(var i=0; i<featureCollection.features.length; ++i) {
		//fill in first title, rights and abstract in fields
		if (i == id) {
			var datasetTitleEl = document.getElementById('dataset_title');
			datasetTitleEl.innerHTML = '';
			datasetTitleEl.textContent = featureCollection.features[i].properties.title;
			var datasetRightsEl = document.getElementById('dataset_rights');
			datasetRightsEl.innerHTML = '';
			datasetRightsEl.textContent = featureCollection.features[i].properties.rights;
			var datasetAbstractEl = document.getElementById('dataset_abstract');
			datasetAbstractEl.innerHTML = '';
			datasetAbstractEl.textContent = featureCollection.features[i].properties.summary;
			//add capabilities anchor
			identifierAnchor = document.createElement('a');
			identifierAnchor.id = 'capabilities_link';
			identifierAnchor.target = '_blank';
			identifierAnchor.href = featureCollection.features[i].properties.capabilitiesLink;
			identifierAnchor.textContent = featureCollection.features[i].properties.capabilitiesLink;
			document.getElementById('capabilities_hybrid').appendChild(identifierAnchor);
			//show hybrid link only if it is there
			if (typeof featureCollection.features[i].properties.capabilitiesLink !== 'undefined' && featureCollection.features[i].properties.capabilitiesLink !== '' && featureCollection.features[i].properties.capabilitiesLink !== null) {
				document.getElementById("capabilities_hybrid").style.display = "block";
				document.getElementById("label_capabilities_hybrid").style.display = "block";
			}
			//add identifier anchor
			identifierAnchor = document.createElement('a');
			identifierAnchor.id = 'dataset_identifier_link';
			identifierAnchor.setAttribute('uuid', featureCollection.features[i].properties.fileIdentifier);
			identifierAnchor.href = '../php/mod_iso19139ToHtml.php?url='+encodeURIComponent(featureCollection.features[i].properties.metadataLink);
			identifierAnchor.target = '_blank';
			identifierAnchor.textContent = featureCollection.features[i].properties.namespace+"#"+featureCollection.features[i].properties.code;
			document.getElementById('dataset_identifier').appendChild(identifierAnchor);
		}
		selectOptions = selectOptions+"<option value='"+featureCollection.features[i].properties.datasetFeedLink+"' url='"+featureCollection.features[i].properties.datasetFeedLink+"' optionid='"+i+"'>"+featureCollection.features[i].properties.title+"</option>";

	}
	//add number of datasets to tab header
	document.getElementById("tab_header_number_datasets").textContent = " ("+featureCollection.features.length+")";
	datasetSelect.innerHTML = selectOptions;
	document.getElementById("dataset_information").style.display = "block";
	var labelDatasetSelect = document.getElementById("label_dataset_select");
	if (labelDatasetSelect) labelDatasetSelect.style.display = "block";
	//preselect option
	var selectedOpt = datasetSelect.querySelector("option[optionid='" + id + "']");
	if (selectedOpt) selectedOpt.selected = true;
	datasetSelect.addEventListener('change', function() {
		var selectedOption = this.options[this.selectedIndex];
		optionSelected = selectedOption.getAttribute('optionid');
		//alert(optionSelected);
		showDatasetList(featureCollection,optionSelected);
		//zoom viewer to extent and highlight vector of current extent
		drawMetadataPolygon(featureCollection.features[optionSelected]);
		method =  "getDatasetFeedObjectFromUrl";
        	data = this.value;
		//resetForm();
		callServer(data,method);

	});
	method =  "getDatasetFeedObjectFromUrl";
	//call second feed with first entry for default
        data = featureCollection.features[0].properties.datasetFeedLink;
	datasetFeedObject = callServer(data,method);
}

function showDatasetEntryList(featureCollection, id) {
	if (id === undefined) id = 0;
	if (featureCollection == null) {
		alert("No parseable content found");
		return false;
	}
	//remove old select element for the different possible representations (formats, crs, ...)
	var repListEl = document.getElementById('dataset_representation_list');
	repListEl.innerHTML = '';
	//generate new select element
	var datasetEntrySelect = document.createElement('select');
	datasetEntrySelect.id = 'dataset_representation_select';
	repListEl.appendChild(datasetEntrySelect);
	//initialize options
	var selectROptions = "";
	//iterate over all possible representations, which are modeled as entries in the dataset feed (here features of the featureCollection)
	for(var i=0; i<featureCollection.features.length; ++i) {
		selectROptions = selectROptions+"<option value='"+i+"' url='"+featureCollection.features[i].properties.datasetFeedLink+"'>"+featureCollection.features[i].properties.title+"</option>";
	}
	document.getElementById("tab_header_number_representations").textContent = " ("+featureCollection.features.length+")";
	datasetEntrySelect.innerHTML = selectROptions;
	fillSectionList(featureCollection, id);

	datasetEntrySelect.addEventListener('change', function() {
    DlSet.urls = [];
    DlSet.names = [];
		fillSectionList(featureCollection,this.value);

	});
}

function fillSectionList(featureCollection, k) {
    //console.log(featureCollection)
    bboxFiles.removeAllFeatures();
		var secOption = document.getElementById('section_option');
		if (secOption) secOption.remove();
		//initialize option string
		var selectFOptions = "";
		//count number of links in representation
		var numberOfLinks = featureCollection.features[k].properties.link.length;
		if (numberOfLinks >= 1 || numberOfLinks === undefined) {
			//show list
			document.getElementById("representation_select").style.display = "block";
			//deactivate mapframe2 by default
			document.getElementById("mapframe_file_list").style.display = "none";
			//$("#multi_select").css("display","none");
			document.getElementById("representation_info").style.display = "block";
			//extent size of outer fieldset
			var clientEl = document.getElementById("client");
			if (clientEl) clientEl.style.height = "730px";
		} else {
			alert("No links to datasets or parts of them found in feed!");
		}
		var oldDlLinkList = document.getElementById("download_link_list");
		if (oldDlLinkList) oldDlLinkList.remove();
		downloadLinkList = document.createElement('ul');
		downloadLinkList.id = 'download_link_list';
		document.getElementById('section_list').appendChild(downloadLinkList);
    for (var i = 0; i < numberOfLinks; i++) {
			if (featureCollection.features[k].properties.link[i]['@attributes'].bbox == '' || featureCollection.features[k].properties.link[i]['@attributes'].bbox === undefined) {
				//show simple link foreach part
				//$("#download_link").remove();
				//show Downloadlink
				if (featureCollection.features[k].properties.link[i]['@attributes'].length == '' || featureCollection.features[k].properties.link[i]['@attributes'].length === undefined) {
					downloadLink = "<li><a target='_blank' value='download_link_"+i+"' href='"+featureCollection.features[k].properties.link[i]['@attributes'].href+"' title='"+featureCollection.features[k].properties.link[i]['@attributes'].title+"'>"+featureCollection.features[k].properties.link[i]['@attributes'].title+"</li>";
				} else {
					downloadLink = "<li><a target='_blank' value='download_link_"+i+"' href='"+featureCollection.features[k].properties.link[i]['@attributes'].href+"' title='"+featureCollection.features[k].properties.link[i]['@attributes'].title+"'>"+featureCollection.features[k].properties.link[i]['@attributes'].title+" - (~"+featureCollection.features[k].properties.link[i]['@attributes'].length / 1000000 +" MB)"+"</li>";
				}
				//append link
				downloadLinkList.insertAdjacentHTML('beforeend', downloadLink);
				//selectFOptions = selectFOptions+"<option value='"+i+"' url='"+featureCollection.features[k].properties.link[i]['@attributes'].href+"' title='"+featureCollection.features[k].properties.link[i]['@attributes'].title+"'  onclick='window.open(\""+featureCollection.features[k].properties.link[i]['@attributes'].href+"\");'>"+featureCollection.features[k].properties.link[i]['@attributes'].title+"</option>";
			} else {
        ext = featureCollection.features[k].properties.link[i]['@attributes'].bbox;
				extArrayNew = new Array();
				extArray = ext.trim().split(/[\s,]+/);
				//sort array to lat lon
				extArrayNew[0] = extArray[1];
				extArrayNew[1] = extArray[0];
				extArrayNew[2] = extArray[3];
				extArrayNew[3] = extArray[2];
                		bound = OpenLayers.Bounds.fromArray(extArrayNew);
				attributes = {id: i, url:featureCollection.features[k].properties.link[i]['@attributes'].href, title: featureCollection.features[k].properties.link[i]['@attributes'].title};
                		box = new OpenLayers.Feature.Vector(bound.toGeometry(),attributes);
                		bboxFiles.addFeatures(box);
				//selectFOptions = selectFOptions+"<option value='"+i+"' url='"+featureCollection.features[k].properties.link[i]['@attributes'].href+"' title='"+featureCollection.features[k].properties.link[i]['@attributes'].title+"' onclick='highlightFeatureIndexById("+i+",true);' onmouseover='highlightFeatureIndexById("+i+",false);'>"+featureCollection.features[k].properties.link[i]['@attributes'].title+"</option>";
			}

               	}
		//set number of links:
		document.getElementById("number_of_tiles").textContent = " ("+numberOfLinks+"<?php echo " tile(s)"?>"+")";

		if (bboxFiles.features.length >= 1) {//TODO
			//show mapframe
			document.getElementById("mapframe_file_list").style.display = "block";
			//extent size of outer fieldset
			var clientEl = document.getElementById("client");
			if (clientEl) clientEl.style.height = "900px";
			bound = bboxFiles.getDataExtent();
			//Add wms layer from mb_metadata table (bounding_geom column)
			<?php echo "\n".str_replace("$('#dataset_identifier_link').attr('uuid')", "(document.getElementById('dataset_identifier_link') ? document.getElementById('dataset_identifier_link').getAttribute('uuid') : '')", $metadataPolygonLayer)."\n"?>
			mapframe_file_list.addLayers([wms222]);
			//Add polygon layer from mb_metadata tables bounding_geom column
			if (document.getElementById('representations').classList.contains('active')) {
				mapframe_file_list.zoomToExtent(bound);
				pendingFileListBounds = null;
			} else {
				pendingFileListBounds = bound;
			}
			//set number of tiles
			bboxFiles.features.length
      //console.log(bboxFiles.features);
			bboxFiles.events.on({
				"featureselected": function(event){
          var repSelect = document.getElementById("dataset_representation_select");
          var selected_format = (repSelect && repSelect.selectedIndex >= 0) ? repSelect.options[repSelect.selectedIndex].text : "";
          selected_format = encodeURIComponent(selected_format.split(" ").splice(-1))

					//console.log(event)
          //console.log(selected_format)
        	var feature = event.feature;
        	var id = feature.attributes.id;
					var url_tmp = feature.attributes.url;

          // decode uri as long as its encoded
          // had problemes with already encoded urls
          if(url_tmp != decodeURIComponent(url_tmp)){
            url = decodeURIComponent(url_tmp)
            while(url != url_tmp)
               url_tmp = url;
               url = decodeURIComponent(url_tmp)
          }else{
              url=url_tmp
          }

          //console.log(encodeURIComponent(url))
          //console.log(url)
          //console.log(feature.attributes.title)
          if(encodeURIComponent(url).toLowerCase().includes(selected_format.toLowerCase()) || (selected_format.toUpperCase() === "ZIPFILE" && url.toLowerCase().includes(".zip"))){
            //DlSet.urls.push(btoa(encodeURIComponent(url)));
            //DlSet.names.push(btoa(feature.attributes.title));
            DlSet.urls.push(encodeURIComponent(url));
            DlSet.names.push(feature.attributes.title);
          }

      					var oldDlLink = document.getElementById("download_link");
      					if (oldDlLink) oldDlLink.remove();

                // make enties unique, actually a bad workaround because
                // openlayers click events are x times the selection
                DlSet.urls = DlSet.urls.filter((v, i, a) => a.indexOf(v) === i);
                DlSet.names = DlSet.names.filter((v, i, a) => a.indexOf(v) === i);
                      					//show Downloadlink
					//console.log(DlSet.urls.length)
		//create link do django download servie if more than one tile selected
		//if (document.getElementById("user_id").getAttribute("value") == 2){
				//Ticket: For wfs outputFormat v3.2 Links are not working due to "+" being decoded to " " automatically -> Has to be encoded due to that
  				if(url.includes("+")){
     				url = url.replace("+", "%2B");
  				}
                if(DlSet.urls.length > 1){

                    downloadLink = document.createElement('a');
                    downloadLink.setAttribute('onclick', "sendtodjango()");
                    downloadLink.target = '_blank';
                    downloadLink.id = 'download_link';
                    downloadLink.textContent = "<?php echo _mb("Start download, a zip file will be mailed to you!");?>";
                    document.getElementById('section_list').appendChild(downloadLink);

                }else{
          					downloadLink = document.createElement('a');
          					downloadLink.href = url;
          					downloadLink.target = '_blank';
          					downloadLink.id = 'download_link';
      					    if (feature.attributes.length == '' || feature.attributes.length === undefined) {
      						          downloadLink.textContent = feature.attributes.title;
      					    } else {
      						          downloadLink.textContent = feature.attributes.title+" - (~"+feature.attributes.length / 1000000+" MB)";
      					    }
          					document.getElementById('section_list').appendChild(downloadLink);
               }

              //console.log(DlSet.urls);
        },
          "featureunselected": function(event) {
                var feature = event.feature;
                var id = feature.attributes.id;
                var url_tmp = feature.attributes.url;

                if(url_tmp != decodeURIComponent(url_tmp)){
                  url = decodeURIComponent(url_tmp)
                  while(url != url_tmp)
                     url_tmp = url;
                     url = decodeURIComponent(url_tmp)
                }else{
                    url=url_tmp
                }


		            //DlSet.names = arrayRemove(DlSet.names, btoa(feature.attributes.title));
                //DlSet.urls = arrayRemove(DlSet.urls, btoa(encodeURIComponent(url)));
                DlSet.names = arrayRemove(DlSet.names, feature.attributes.title);
                DlSet.urls = arrayRemove(DlSet.urls, encodeURIComponent(url));
                //console.log(encodeURIComponent(url));
                //console.log(DlSet.urls.length);
          }
			});
		}
}

function sendtodjango(){

  DlSet.user_id = document.getElementById("user_id").getAttribute("value");
  DlSet.user_email = document.getElementById("user_email").getAttribute("value");
  DlSet.user_name = document.getElementById("user_name").getAttribute("value");
  DlSet.session_id = document.getElementById("session_id").getAttribute("value");
  DlSet.uuid = uuidv4();
  DlSet.timestamp = Date.now();
  DlSet.scriptname = window.location.pathname.substring(window.location.pathname.lastIndexOf('/')+1);
  DlSet.lang = navigator.language || navigator.userLanguage;
  host = location.protocol.concat("//").concat(window.location.hostname);

  var DlJSON = {user_id: DlSet.user_id, user_name:DlSet.user_name , session_id:DlSet.session_id , user_email: DlSet.user_email, uuid: DlSet.uuid, timestamp: DlSet.timestamp, scriptname: DlSet.scriptname, names:DlSet.names, urls:DlSet.urls, lang:DlSet.lang};
  url = host.concat("/manage/download")
  data = JSON.stringify(DlJSON)
  //console.log(data)

  fetch(url, {
    method: "POST",
    body: data
  }).then(function(response) {
    if (response.status === 200) {
      alert("<?php echo _mb("Download finished!");?>");
    } else if (response.status === 403) {
      alert("<?php echo _mb("Unauthorized!");?>");
    } else if (response.status === 400) {
      alert("<?php echo _mb("No space left, please try again later!!");?>");
    } else if (response.status === 409) {
      alert("<?php echo _mb("Maximum 20 tiles allowed!");?>");
    } else if (response.status === 418) {
      alert("<?php echo _mb("Host not in whitelist, please contact an Administrator!");?>");
    } else if (response.status === 500) {
      alert("<?php echo _mb("Something went wrong, please contact an Administrator!");?>");
    }
  });

sf.square.unselectAll();
alert("<?php echo _mb("Download started, email will be send to ");?>".concat(DlSet.user_email))
}


function arrayRemove(arr, value) {
  return arr.filter(function(ele){
  return ele != value;
});
}

function uuidv4() {
  return ([1e7]+-1e3+-4e3+-8e3+-1e11).replace(/[018]/g, c =>
    (c ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> c / 4).toString(16)
  )
}

function drawMetadataPolygons(featureCollection) {
	 var type = "geojson";
         var features = formats['in'][type].read(featureCollection);
         var bounds;
         if(features) {
             if(features.constructor != Array) {
                 features = [features];
             }
             for(var i=0; i<features.length; ++i) {
                 if (!bounds) {
                     bounds = features[i].geometry.getBounds();
                 } else {
                     bounds.extend(features[i].geometry.getBounds());
                 }
             }
	     //delete old features:
       bboxFiles.removeAllFeatures();
	     bboxDataset.removeAllFeatures();
             bboxDataset.addFeatures(features);
             mapframe_dataset_list.zoomToExtent(bounds);
	} else {
             mapframe_dataset_list.setCenter(new OpenLayers.LonLat(<?php echo $olCentreLon; ?>, <?php echo $olCentreLat; ?>), <?php echo $olScale; ?>);
	}
}

function drawMetadataPolygon(feature) {
	 var type = "geojson";
         var features = formats['in'][type].read(feature);
         var bounds;
         if(features) {
             if(features.constructor != Array) {
                 features = [features];
             }
             for(var i=0; i<features.length; ++i) {
                 if (!bounds) {
                     bounds = features[i].geometry.getBounds();
                 } else {
                     bounds.extend(features[i].geometry.getBounds());
                 }
             }
	     //delete old features:
	     bboxDataset.removeAllFeatures();
             bboxDataset.addFeatures(features);
             mapframe_dataset_list.zoomToExtent(bounds);
	} else {
             mapframe_dataset_list.setCenter(new OpenLayers.LonLat(<?php echo $olCentreLon; ?>, <?php echo $olCentreLat; ?>), <?php echo $olScale; ?>);
	}
}

function highlightFeatureIndexById(id, open) {
	features = bboxFiles.features;
	for(var i=0; i<features.length; ++i) {
		if(features[i].attributes.id == id) {
			index = i;
			break;
		}
	}
	//unselect all if one is selected
	sf.unselectAll();
	sf.select(bboxFiles.features[index]);
	if (open) {
		window.open(bboxFiles.features[index].attributes.url,'download_window');
	}
}
