/*global tstring, page_globals, SHOW_DEBUG, row_fields, common, page*/
/*eslint no-undef: "error"*/

"use strict";



function map_factory() {

    // vars
    // target. DOM element where map is placed
    this.target = null

    // data. Database parsed rows data to create the map
    this.data = null

    // source_maps
    this.source_maps = {}

    // popup_builder. Use custom options popup_builder function or fallback to default. false: markers without popup
    this.popup_builder = null

    // tooltip_options. Optional custom Leaflet tooltip options (like className), merged over the defaults
    this.tooltip_options = null

    // default map vars set
    this.map = null
    this.layer_control = false
    this.loaded_document = false
    this.icon_main = null
    this.icon_finds = null
    this.icon_uncertain = null
    this.popupOptions = null
    this.current_layer = null
    this.current_group = null
    this.option_selected = null

    // initial_map_data. Default fallback positions
    this.initial_map_data = {
        lat: 40.65993615913156,
        lon: -3.2304345278385687,
        zoom: 5, // (13 for dare, 8 for osm)
        alt: 0
    }

    // source_maps. Default fallback
    this.source_maps = [
        {
            name: "osm",
            url: '//{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
            default: true
        },
        {
            name: "arcgis",
            url: '//server.arcgisonline.com/ArcGIS/' + 'rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'
        }
    ]

    // icon_main (default icon properties)
    this.icon_main = null // set on parse

    // popup_options
    this.popup_options


    // map_container (created inside map_container)
    this.map_container = null

    // parent container
    this.container = null



    /**
    * INIT
    */
    this.init = function (options) {
        if (SHOW_DEBUG === true) {
            // console.log("--> map_factory init options:",options)
        }

        const self = this

        // options
        const source_maps = options.source_maps || self.source_maps
        const popup_builder = options.popup_builder === false
            ? null
            : (options.popup_builder || self.build_popup_content)
        const tooltip_builder = options.tooltip_builder || self.build_tooltip_content
        const tooltip_options = options.tooltip_options || {}
        const map_position = options.map_position || self.initial_map_data
        const map_container = options.map_container || self.map_container
        const container = options.container
        const legend = options.legend || null
        const popup_options = options.popup_options || {
            // maxWidth						Number	300	Max width of the popup, in pixels.
            maxWidth: 420,
            // minWidth						Number	50	Min width of the popup, in pixels.
            // maxHeight					Number	null	If set, creates a scroll-able container of the given height inside a popup if its content exceeds it.
            // maxHeight : 420,
            // autoPan						Boolean	true	Set it to false if you don't want the map to do panning animation to fit the opened popup.
            // autoPanPaddingTopLeft		Point	null	The margin between the popup and the top left corner of the map view after autopanning was performed.
            // autoPanPaddingBottomRight	Point	null	The margin between the popup and the bottom right corner of the map view after autopanning was performed.
            // autoPanPadding				Point	Point(5, 5)	Equivalent of setting both top left and bottom right autopan padding to the same value.
            // keepInView					Boolean	false	Set it to true if you want to prevent users from panning the popup off of the screen while it is open.
            // closeButton					Boolean	true	Controls the presence of a close button in the popup.
            closeButton: false,
            // autoClose					Boolean	true	Set it to false if you want to override the default behavior of the popup closing when another popup is opened.
            // closeOnEscapeKey				Boolean	true	Set it to false if you want to override the default behavior of the ESC key for closing of the popup.
            // closeOnClick					Boolean	*	Set it if you want to override the default behavior of the popup closing when user clicks on the map. Defaults to the map's closePopupOnClick option.
            // className					String	''	A custom CSS class name to assign to the popup.
            className: 'map_popup'
        }
        const icon_main = options.marker_icon
            ? L.icon(options.marker_icon)
            : L.icon({
                iconUrl: page_globals.__WEB_TEMPLATE_WEB__ + "/assets/lib/leaflet/images/naranja.png",
                shadowUrl: page_globals.__WEB_TEMPLATE_WEB__ + "/assets/lib/leaflet/images/marker-shadow.png",
                iconSize: [47, 43], // size of the icon
                shadowSize: [41, 41], // size of the shadow
                iconAnchor: [10, 19], // point of the icon which will correspond to marker's location
                shadowAnchor: [0, 20],  // the same for the shadow
                popupAnchor: [12, -20] // point from which the popup should open relative to the iconAnchor
            })


        // fix vars
        self.source_maps = source_maps
        self.map_position = map_position
        self.map_container = map_container
        self.container = container
        self.popup_builder = popup_builder
        self.tooltip_builder = tooltip_builder
        self.tooltip_options = tooltip_options
        self.popup_options = popup_options
        self.icon_main = icon_main
        self.legend = legend


        return self.render_base_map()
    }//end init



    /**
    * RENDER_BASE_MAP
    */
    this.render_base_map = function () {

        const self = this

        return new Promise(function (resolve) {

            // reset map if already exists instance
            if (self.map) {
                self.map.off(); // clear All Event Listeners
                self.map.remove();	// remove map
            }

            // map position
            const map_position = self.map_position
            const map_x = parseFloat(map_position.lat)
            const map_y = parseFloat(map_position.lon)
            const map_zoom = parseInt(map_position.zoom)
            const map_alt = parseInt(map_position.alt)

            // reset map vars
            self.map = null
            self.layer_control = false
            self.loaded_document = false
            self.icon_finds = null
            self.icon_uncertain = null
            self.popupOptions = null
            self.current_layer = null
            self.current_group = null
            self.option_selected = null

            // layer. Add layer to map
            let default_layer = null
            const base_maps = {} // layer selector
            for (let i = 0; i < self.source_maps.length; i++) {

                const source_map = self.source_maps[i]
                const layer = new L.TileLayer(source_map.url, source_map.options)

                base_maps[source_map.name] = layer

                if (i === 0 || source_map.default === true) {
                    default_layer = layer
                }
            }

            const container = self.map_container || common.create_dom_element({
                element_type: "div",
                class_name: "map",

                parent: self.container
            })
            self.map_container = container

            // map
            self.map = new L.map(container, { layers: [default_layer], center: new L.LatLng(map_x, map_y), zoom: map_zoom });

            // layer selector
            self.layer_control = L.control.layers(base_maps).addTo(self.map);

            // disable zoom handlers
            self.map.scrollWheelZoom.disable();

            // popupOptions
            self.popupOptions = self.popup_options

            // legend
            if (self.legend && typeof self.legend === "function") {
                const legend_node = self.legend()
                self.map_container.appendChild(legend_node)
            }


            resolve(self.map)
        })
    }//end render_base_map



    /**
    * PARSE_DATA_TO_MAP
    */
    this.parse_data_to_map = function (data, caller_mode) {

        const self = this

        return new Promise(function (resolve) {

            // reset. Reset all map layers
            if (self.current_group) {
                // Reset points
                self.current_group.clearLayers();
            }

            // no data check cases
            if (!data || data.length < 1) {
                self.render_base_map()
                resolve(self.map_container)
                return false
            }

            // Group data elements by place
            const group_data = (data[0].geojson)
                ? self.group_by_place_geojson(data)
                : self.group_by_place(data)
            const group_data_length = group_data.length

            // create marker. Build marker with custom icon, popup (click)
            // and tooltip (hover - lightweight preview of what's at this
            // location, built from data already on hand so no extra fetch
            // is needed just to hover)
            // accessible name of a marker (it is focusable): how many records it holds
            const marker_name = function (element) {
                const n = (element.group && element.group.length) || 1
                return (tstring.map_marker || '{n} records here').replace('{n}', n)
            }

            // tooltip options. Defaults, plus the optional custom ones received on init (like a className)
            const tooltip_options = Object.assign({
                direction: 'top',
                offset: [0, -20],
                sticky: false
            }, self.tooltip_options)

            const create_marker = function (element, latlng, marker_icon, popup, tooltip_content) {
                const marker = L.marker(latlng, { icon: marker_icon, alt: marker_name(element) })
                if (popup) {
                    marker.bindPopup(popup, self.popupOptions)
                }
                if (tooltip_content) {
                    marker.bindTooltip(tooltip_content, tooltip_options)
                }
                marker.on('click', function (e) { // click also fires on Enter (keyboard), unlike mousedown
                    // event publish map_selected_marker
                    event_manager.publish('map_selected_marker', {
                        item: element,
                        event: e
                    })
                })
                return marker
            }

            const ar_markers = []
            for (let i = group_data_length - 1; i >= 0; i--) {

                const element = group_data[i]

                // marker_icon
                const marker_icon = element.marker_icon
                    ? L.icon(element.marker_icon)
                    : self.icon_main // already parsed on init

                const tooltip_content = self.tooltip_builder ? self.tooltip_builder(element) : null

                // popup (click). None when the caller disabled it (popup_builder: false).
                // Lazy: Leaflet calls this function to build the content only when the popup is
                // actually opened, instead of eagerly for every marker up front
                const popup = self.popup_builder
                    ? function () { return self.popup_builder(element) }
                    : null

                if (element.geojson) {

                    for (let k = 0; k < element.geojson.length; k++) {

                        const geojsonFeature = element.geojson[k].layer_data

                        const marker = L.geoJSON(geojsonFeature, {
                            pointToLayer: function (feature, latlng) {
                                // return create_marker(element, latlng, marker_icon, popup)
                                return L.marker(latlng, { icon: marker_icon, alt: marker_name(element) })
                            },
                            onEachFeature: function (feature, layer) {
                                if (popup) {
                                    layer.bindPopup(popup, self.popupOptions)
                                }
                                if (tooltip_content) {
                                    layer.bindTooltip(tooltip_content, tooltip_options)
                                }
                            }
                        })

                        marker.on('click', function (e) { // click also fires on Enter (keyboard), unlike mousedown
                            // event publish map_selected_marker
                            event_manager.publish('map_selected_marker', {
                                item: element,
                                event: e
                            })
                        })

                        ar_markers.push(marker)
                    }

                } else {

                    const marker = create_marker(element, [element.lat, element.lon], marker_icon, popup, tooltip_content)
                    ar_markers.push(marker)
                }
            }

            // group . Create a layer group and add to map
            if (ar_markers.length > 0) {

                const cluster_markers = L.markerClusterGroup({
                    spiderfyOnMaxZoom: true,
                    showCoverageOnHover: false,
                    zoomToBoundsOnClick: true,
                    maxClusterRadius: 30,
                    iconCreateFunction: function (cluster) {
                        return L.divIcon({ html: cluster.getChildCount(), className: 'mycluster', iconSize: L.point(40, 40) });
                    }
                })
                for (let k = 0; k < ar_markers.length; k++) {
                    cluster_markers.addLayer(ar_markers[k])
                }
                self.map.addLayer(cluster_markers);
            }

            // feature_group . Fit points positions on map and adjust the zoom
            if (ar_markers && ar_markers.length > 0) {
                const feature_group = new L.featureGroup(ar_markers)
                if (feature_group) {

                    self.map.fitBounds(feature_group.getBounds())

                    if (self.map.getZoom() > 18) {
                        self.map.setZoom(18)
                    }
                }
            }

            self.map.on('popupopen', function (e) {
                const wrapper = e.popup._wrapper
                const ar_img = wrapper.querySelectorAll('img')
                if (ar_img) {
                    for (let i = 0; i < ar_img.length; i++) {
                        if (!ar_img[i].classList.contains('loaded')) {
                            ar_img[i].image_in_dom()
                        }
                    }
                }
            });


            resolve(self.map_container)
        })
    }//end parse_data_to_map



    /**
    * GROUP_BY_PLACE
    * Group results rows by property 'lugar' (place)
    */
    this.group_by_place = function (data) {

        const group_data = []

        const data_length = data.length
        for (let i = 0; i < data_length; i++) {

            const item = data[i]
            const group_data_item = group_data.find(el => el.lat === item.lat && el.lon === item.lon)

            if (group_data_item) {
                // already exists
                group_data_item.group.push(item.data)
            } else {
                // create new one
                const new_item = {
                    lat: item.lat,
                    lon: item.lon,
                    geojson: item.geojson,
                    marker_icon: item.marker_icon,
                    group: [item.data]
                }
                group_data.push(new_item)
            }
        }

        return group_data
    }//end group_by_place



    /**
    * GROUP_BY_PLACE_GEOJSON
    * Group results rows by property 'lugar' (place)
    */
    this.group_by_place_geojson = function (data) {

        const group_data = []

        const data_length = data.length
        for (let i = 0; i < data_length; i++) {

            const element = data[i]
            // skip malformed geodata instead of breaking the whole map
            const geojson = Array.isArray(element.geojson) ? element.geojson : []
            const geojson_length = geojson.length

            for (let k = 0; k < geojson_length; k++) {

                const features = geojson[k] && geojson[k].layer_data && Array.isArray(geojson[k].layer_data.features)
                    ? geojson[k].layer_data.features
                    : []

                for (let g = 0; g < features.length; g++) {

                    const coordinates = features[g] && features[g].geometry ? features[g].geometry.coordinates : null
                    if (!Array.isArray(coordinates) || coordinates.length < 2) {
                        continue
                    }
                    const lat = coordinates[0]
                    const lon = coordinates[1]

                    const group_data_item = group_data.find(el => el.lat === lat && el.lon === lon)
                    if (group_data_item) {
                        // already exists
                        group_data_item.group.push(element.data)
                    } else {
                        // create new one
                        const new_item = {
                            lat: lat,
                            lon: lon,
                            geojson: [geojson[k]],
                            marker_icon: element.marker_icon,
                            group: [element.data],
                        }
                        group_data.push(new_item)
                    }
                    break; // only first is used to group
                }
            }
        }

        return group_data
    }//end group_by_place_geojson



    /**
    * BUILD_POPUP_CONTENT
    * Send callback option to overwrite current function
    */
    this.build_popup_content = function (data) {

        console.log("(!) Using default build_popup_content function:", data);

        const self = this

        const popup_wrapper = common.create_dom_element({
            element_type: "div",
            class_name: "popup_wrapper",
            inner_html: "TITLE: " + data.title + " [" + data.section_id + "]"
        })

        return popup_wrapper
    }//end build_popup_content



    /**
    * BUILD_TOOLTIP_CONTENT
    * Lightweight hover preview, built only from data already available at
    * marker-creation time (title + count of records at this location) -
    * no extra fetch needed just to hover, unlike the click popup which can
    * trigger load_marker_details() for richer info.
    * Send callback option (tooltip_builder) to overwrite current function.
    */
    this.build_tooltip_content = function (data) {

        const group = data.group || []
        const group_length = group.length

        if (group_length < 1) {
            return ''
        }

        const max_titles = 2
        const max_title_length = 70

        const tooltip_wrapper = common.create_dom_element({
            element_type: "div",
            class_name: "map_tooltip"
        })

        const list = common.create_dom_element({
            element_type: "ul",
            class_name: "map_tooltip__list",
            parent: tooltip_wrapper
        })

        const to = Math.min(max_titles, group_length)
        for (let i = 0; i < to; i++) {
            const item = group[i]
            let title = item.title || item.name || (item.tpl + ' - ' + item.section_id)
            if (title.length > max_title_length) {
                title = title.substring(0, max_title_length).trim() + '...'
            }
            common.create_dom_element({
                element_type: "li",
                inner_html: title,
                parent: list
            })
        }

        if (group_length > max_titles) {
            common.create_dom_element({
                element_type: "div",
                class_name: "map_tooltip__more",
                inner_html: "+" + (group_length - max_titles),
                parent: tooltip_wrapper
            })
        }

        return tooltip_wrapper
    }//end build_tooltip_content



    /**
    * RESET_MAP
    */
    this.reset_map = function () {

        const self = this

        const map_data = self.initial_map_data

        self.map.setView(new L.LatLng(map_data.lat, map_data.lon), map_data.zoom);

        return true
    }//end reset_map



}//end map_factory
