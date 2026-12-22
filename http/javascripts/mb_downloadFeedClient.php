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
DlSet.sizes = [];
DlSet.urlSet = new Set();
var selectionUiTimer = null;
var lastSelectedFeature = null;
var lastSelectedUrl = "";

function resetDlSet() {
	DlSet.urls = [];
	DlSet.names = [];
	DlSet.sizes = [];
	DlSet.urlSet.clear();
	lastSelectedFeature = null;
	lastSelectedUrl = "";
}

function getSelectedFormatInfo() {
	var repSelect = document.getElementById("dataset_representation_select");
	var txt = (repSelect && repSelect.selectedIndex >= 0) ? repSelect.options[repSelect.selectedIndex].text : "";
	var fmt = encodeURIComponent(txt.split(" ").splice(-1));
	return { lower: fmt.toLowerCase(), upper: fmt.toUpperCase() };
}

function scheduleSelectionUiUpdate() {
	if (selectionUiTimer) return;
	selectionUiTimer = setTimeout(function() {
		selectionUiTimer = null;
		updateSelectionUi();
	}, 0);
}

function updateSelectionUi() {
	var oldDlLink = document.getElementById("download_link");
	if (oldDlLink) oldDlLink.remove();
	var oldStatusBox = document.getElementById("download_link_list_box");
	if (oldStatusBox) oldStatusBox.textContent = "";

	var count = DlSet.urls.length;
	if (count === 0) return;

	var sectionList = document.getElementById('section_list');
	if (!sectionList) return;

	var downloadLink;
	if (count > 1) {
		downloadLink = document.createElement('button');
		downloadLink.type = 'button';
		downloadLink.id = 'download_link';
		downloadLink.textContent = "<?php echo _mb("Downloadliste erzeugen");?> (" + count + ")";
		downloadLink.onclick = function() { renderRemoteListLinks(); };
		sectionList.appendChild(downloadLink);
	} else if (lastSelectedFeature) {
		var singleUrl = lastSelectedUrl || DlSet.urls[0];
		if (singleUrl.includes("+")) {
			singleUrl = singleUrl.replace("+", "%2B");
		}
		downloadLink = document.createElement('a');
		downloadLink.href = singleUrl;
		downloadLink.target = '_blank';
		downloadLink.id = 'download_link';
		if (lastSelectedFeature.attributes.length == '' || lastSelectedFeature.attributes.length === undefined) {
			downloadLink.textContent = lastSelectedFeature.attributes.title;
		} else {
			downloadLink.textContent = lastSelectedFeature.attributes.title + " - (~" + lastSelectedFeature.attributes.length / 1000000 + " MB)";
		}
		sectionList.appendChild(downloadLink);
	}
}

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
	mapframe_dataset_list = new OpenLayers.Map('mapframe_dataset_list', {tileManager: null, autoUpdateSize: false});
	datasetInfoEl.classList.remove('active');
	representationsEl.classList.add('active');
	mapframe_file_list = new OpenLayers.Map('mapframe_file_list', {tileManager: null, autoUpdateSize: false});
	var fileListNavControls = mapframe_file_list.getControlsByClass('OpenLayers.Control.Navigation');
	if (fileListNavControls.length > 0) {
		fileListNavControls[0].zoomBoxEnabled = false;
		if (fileListNavControls[0].zoomBox) {
			fileListNavControls[0].zoomBox.deactivate();
		}
	}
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



	bboxFiles = new OpenLayers.Layer.Vector("File bounding boxes", {
		styleMap: new OpenLayers.StyleMap({
			'default': OpenLayers.Util.extend(
				OpenLayers.Util.extend({}, OpenLayers.Feature.Vector.style['default']),
				{
					strokeWidth: 2,
					strokeColor: "#b36b00",
					fillOpacity: 0.3
				}
			)
		})
	});
	mapframe_dataset_list.addLayers([<?php echo $addBackgroundLayerUpper; ?>]);
	mapframe_dataset_list.addLayers([bboxDataset]);
	mapframe_dataset_list.addControl(new OpenLayers.Control.MousePosition());
	mapframe_dataset_list.addControl(new OpenLayers.Control.PanPanel({slideFactor: 200}));
	mapframe_file_list.addLayers([<?php echo $addBackgroundLayerLower; ?>]);
	mapframe_file_list.addLayers([bboxFiles]);
	mapframe_file_list.addControl(new OpenLayers.Control.MousePosition());
	mapframe_file_list.addControl(new OpenLayers.Control.PanPanel({slideFactor: 200}));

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
var inputAddress = document.createElement('input');
inputAddress.id = 'geographicName';
inputAddress.placeholder = '<?php echo _mb("Search for addresses");?>';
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

      function setActiveVpanelTool(toolClass) {
        var sq = mapframe_file_list.div.querySelector('.vpanel .squareItemInactive, .vpanel .squareItemActive');
        var nv = mapframe_file_list.div.querySelector('.vpanel .navigateItemInactive, .vpanel .navigateItemActive');
        if (sq) sq.classList.toggle('active', toolClass === 'square');
        if (nv) nv.classList.toggle('active', toolClass === 'navigate');
      }

      var b1 = new OpenLayers.Control.Button({
        trigger: function() { sf.multi.deactivate();sf.square.activate();mapframe_file_list.div.style.cursor = "crosshair";setActiveVpanelTool('square');},
        displayClass: "square",
        title: "Rechteck - Kachelauswahl"
      });

      var b2 = new OpenLayers.Control.Button({
        trigger: function() { sf.multi.activate();sf.square.deactivate();mapframe_file_list.div.style.cursor = "grab";setActiveVpanelTool('navigate');},
        displayClass: "navigate",
        title: "Verschieben - Kachelauswahl"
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
              // Unlimited client-side link list selection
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
sf.multi.handlers.feature.stopDown = false;
setActiveVpanelTool('navigate');
mapframe_file_list.div.style.cursor = "grab";
var middlePanning = false;
var middlePanLastX = 0;
var middlePanLastY = 0;
mapframe_file_list.div.addEventListener("mousedown", function(e) {
  if (e.button === 1 && sf.square && sf.square.active) {
    e.preventDefault();
    e.stopPropagation();
    middlePanning = true;
    middlePanLastX = e.clientX;
    middlePanLastY = e.clientY;
    mapframe_file_list.div.style.cursor = "grabbing";
  } else if (sf.multi && sf.multi.active) {
    mapframe_file_list.div.style.cursor = "grabbing";
  }
}, true);
document.addEventListener("mousemove", function(e) {
  if (!middlePanning) return;
  e.preventDefault();
  e.stopPropagation();
  var dx = middlePanLastX - e.clientX;
  var dy = middlePanLastY - e.clientY;
  middlePanLastX = e.clientX;
  middlePanLastY = e.clientY;
  if (dx !== 0 || dy !== 0) {
    mapframe_file_list.moveByPx(dx, dy);
  }
}, true);
document.addEventListener("mouseup", function(e) {
  if (middlePanning && e.button === 1) {
    e.preventDefault();
    e.stopPropagation();
    middlePanning = false;
    mapframe_file_list.pan(0, 0, {animate: false, dragging: false});
    mapframe_file_list.div.style.cursor = (sf.square && sf.square.active) ? "crosshair" : "grab";
  } else if (sf.multi && sf.multi.active) {
    mapframe_file_list.div.style.cursor = "grab";
  }
}, true);

var mapHelpBtn = document.getElementById('map_help_btn');
var mapHelpPopover = document.getElementById('map_help_popover');
if (mapHelpBtn && mapHelpPopover) {
  mapHelpBtn.addEventListener('click', function(e) {
    e.stopPropagation();
    var isOpen = mapHelpPopover.classList.toggle('open');
    mapHelpBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  });
  document.addEventListener('click', function(e) {
    if (mapHelpPopover.classList.contains('open') && !mapHelpPopover.contains(e.target) && e.target !== mapHelpBtn) {
      mapHelpPopover.classList.remove('open');
      mapHelpBtn.setAttribute('aria-expanded', 'false');
    }
  });
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && mapHelpPopover.classList.contains('open')) {
      mapHelpPopover.classList.remove('open');
      mapHelpBtn.setAttribute('aria-expanded', 'false');
    }
  });
}

var resizeMapTimer = null;
window.addEventListener('resize', function() {
  if (resizeMapTimer) clearTimeout(resizeMapTimer);
  resizeMapTimer = setTimeout(function() {
    if (mapframe_dataset_list && mapframe_dataset_list.div && mapframe_dataset_list.div.offsetParent !== null && mapframe_dataset_list.baseLayer && mapframe_dataset_list.getCenter()) {
      mapframe_dataset_list.updateSize();
    }
    if (mapframe_file_list && mapframe_file_list.div && mapframe_file_list.div.offsetParent !== null && mapframe_file_list.baseLayer && mapframe_file_list.getCenter()) {
      mapframe_file_list.updateSize();
    }
  }, 300);
});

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
    resetDlSet();
    var oldDlLink = document.getElementById("download_link");
    if (oldDlLink) oldDlLink.remove();
    var oldStatusBox = document.getElementById("download_link_list_box");
    if (oldStatusBox) oldStatusBox.textContent = "";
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
		var pendingFileFeatures = [];
    for (var i = 0; i < numberOfLinks; i++) {
			var linkAttrs = featureCollection.features[k].properties.link[i]['@attributes'];
			if ((!linkAttrs.wkt || linkAttrs.wkt == '') && (linkAttrs.bbox == '' || linkAttrs.bbox === undefined)) {
				//show simple link foreach part
				//$("#download_link").remove();
				//show Downloadlink
				if (linkAttrs.length == '' || linkAttrs.length === undefined) {
					downloadLink = "<li><a target='_blank' value='download_link_"+i+"' href='"+linkAttrs.href+"' title='"+linkAttrs.title+"'>"+linkAttrs.title+"</li>";
				} else {
					downloadLink = "<li><a target='_blank' value='download_link_"+i+"' href='"+linkAttrs.href+"' title='"+linkAttrs.title+"'>"+linkAttrs.title+" - (~"+linkAttrs.length / 1000000 +" MB)"+"</li>";
				}
				//append link
				downloadLinkList.insertAdjacentHTML('beforeend', downloadLink);
				//selectFOptions = selectFOptions+"<option value='"+i+"' url='"+linkAttrs.href+"' title='"+linkAttrs.title+"'  onclick='window.open(\""+linkAttrs.href+"\");'>"+linkAttrs.title+"</option>";
			} else {
				attributes = {id: i, url:linkAttrs.href, title: linkAttrs.title};
				if (linkAttrs.wkt && linkAttrs.wkt != '') {
					var wktFeatures = formats['in'].wkt.read(linkAttrs.wkt);
					if (wktFeatures) {
						if (wktFeatures.constructor !== Array) {
							wktFeatures = [wktFeatures];
						}
						for (var w = 0; w < wktFeatures.length; w++) {
							wktFeatures[w].attributes = attributes;
							pendingFileFeatures.push(wktFeatures[w]);
						}
					}
				} else {
        ext = linkAttrs.bbox;
				extArrayNew = new Array();
				extArray = ext.trim().split(/[\s,]+/);
				//sort array to lat lon
				extArrayNew[0] = extArray[1];
				extArrayNew[1] = extArray[0];
				extArrayNew[2] = extArray[3];
				extArrayNew[3] = extArray[2];
                		bound = OpenLayers.Bounds.fromArray(extArrayNew);
                		box = new OpenLayers.Feature.Vector(bound.toGeometry(),attributes);
                		pendingFileFeatures.push(box);
				}
				//selectFOptions = selectFOptions+"<option value='"+i+"' url='"+linkAttrs.href+"' title='"+linkAttrs.title+"' onclick='highlightFeatureIndexById("+i+",true);' onmouseover='highlightFeatureIndexById("+i+",false);'>"+linkAttrs.title+"</option>";
			}

               	}
		if (pendingFileFeatures.length > 0) {
			bboxFiles.addFeatures(pendingFileFeatures);
		}
		//set number of links:
		document.getElementById("number_of_tiles").textContent = numberOfLinks + " Kachel(n)";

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
          var feature = event.feature;
          var url = normalizeLinkUrl(feature.attributes.url);
          lastSelectedFeature = feature;
          lastSelectedUrl = url;

          if(!DlSet.urlSet.has(url)){
            DlSet.urlSet.add(url);
            DlSet.urls.push(url);
            DlSet.names.push(feature.attributes.title);
            var rawLen = (feature.attributes.length !== undefined && feature.attributes.length !== '') ? parseInt(feature.attributes.length, 10) : null;
            DlSet.sizes.push((rawLen && !isNaN(rawLen) && rawLen > 0) ? rawLen : null);
          }
          scheduleSelectionUiUpdate();
        },
          "featureunselected": function(event) {
                var feature = event.feature;
                var url = normalizeLinkUrl(feature.attributes.url);
                if(DlSet.urlSet.has(url)){
                  DlSet.urlSet.delete(url);
                  var removeIdx = DlSet.urls.indexOf(url);
                  if(removeIdx !== -1){
                    DlSet.urls.splice(removeIdx, 1);
                    DlSet.names.splice(removeIdx, 1);
                    DlSet.sizes.splice(removeIdx, 1);
                  }
                }
                scheduleSelectionUiUpdate();
          }
			});
		}
}

function normalizeLinkUrl(rawUrl){
  var url = (rawUrl || "").toString().trim();
  for(var i = 0; i < 3; i++){
    if(!/^https?%3A/i.test(url)) break;
    try {
      var next = decodeURIComponent(url);
      if(next === url) break;
      url = next;
    } catch(e) {
      break;
    }
  }
  return url.replace(/ /g, "%20");
}

function getFeedGenerateFrom(){
  try {
    var params = new URLSearchParams(window.location.search);
    var feedUrl = params.get("url") || "";
    var decoded = feedUrl;
    for(var i = 0; i < 3; i++){
      var next = decodeURIComponent(decoded);
      if(next === decoded) break;
      decoded = next;
    }
    var qIdx = decoded.indexOf("?");
    if(qIdx !== -1){
      var fParams = new URLSearchParams(decoded.substring(qIdx + 1));
      return (fParams.get("generateFrom") || "").toLowerCase();
    }
  } catch(e) {}
  return "";
}

function renderRemoteListLinks(){
  var box = document.getElementById("download_link_list_box");
  if(!box) return;
  box.textContent = "";

  var decodedUrls = DlSet.urls.map(function(u){
    return normalizeLinkUrl(u);
  });

  var notice = document.createElement("p");
  notice.style.margin = "4px 0";
  notice.textContent = "Direkte Linkliste zu den Originaldateien (" + decodedUrls.length + " Links):";
  box.appendChild(notice);

  var btnRow = document.createElement("div");
  btnRow.style.margin = "6px 0";

  var copyBtn = document.createElement("button");
  copyBtn.type = "button";
  copyBtn.textContent = "Alle Links kopieren";
  copyBtn.style.marginRight = "8px";
  copyBtn.onclick = function(){
    var text = decodedUrls.join("\n");
    if(navigator.clipboard && navigator.clipboard.writeText){
      navigator.clipboard.writeText(text).then(function(){
        copyBtn.textContent = "Kopiert!";
        setTimeout(function(){ copyBtn.textContent = "Alle Links kopieren"; }, 2000);
      });
    } else {
      window.prompt("Links kopieren (Strg+C):", text);
    }
  };
  btnRow.appendChild(copyBtn);

  var txtBtn = document.createElement("button");
  txtBtn.type = "button";
  txtBtn.textContent = "urls.txt herunterladen";
  txtBtn.onclick = function(){
    var blob = new Blob([decodedUrls.join("\n") + "\n"], {type: "text/plain;charset=utf-8"});
    var a = document.createElement("a");
    a.href = URL.createObjectURL(blob);
    a.download = "urls.txt";
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function(){ URL.revokeObjectURL(a.href); }, 1000);
  };
  btnRow.appendChild(txtBtn);
  box.appendChild(btnRow);

  var maxVisible = 200;
  var renderCount = Math.min(decodedUrls.length, maxVisible);
  var list = document.createElement("ul");
  list.style.paddingLeft = "20px";
  var frag = document.createDocumentFragment();
  for(var i = 0; i < renderCount; i++){
    var li = document.createElement("li");
    var a = document.createElement("a");
    a.href = decodedUrls[i];
    a.target = "_blank";
    var label = DlSet.names[i] || decodedUrls[i];
    if(DlSet.sizes[i] && DlSet.sizes[i] > 0){
      label += " (~" + formatBytes(DlSet.sizes[i]) + ")";
    }
    a.textContent = label;
    li.appendChild(a);
    frag.appendChild(li);
  }
  list.appendChild(frag);
  box.appendChild(list);
  if(decodedUrls.length > maxVisible){
    var more = document.createElement("p");
    more.style.fontStyle = "italic";
    more.textContent = "… und " + (decodedUrls.length - maxVisible) + " weitere Links (alle " + decodedUrls.length + " Links sind vollständig in urls.txt und beim Kopieren enthalten).";
    box.appendChild(more);
  }
}

function formatBytes(bytes){
  if(!bytes || bytes <= 0) return "";
  var mb = bytes / (1024 * 1024);
  if(mb >= 1024) return (mb / 1024).toFixed(2) + " GB";
  return mb.toFixed(1) + " MB";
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
