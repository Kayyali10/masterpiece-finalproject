
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIconRetina from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

const DEFAULT_CENTER = [31.24, 36.51];
const DEFAULT_ZOOM = 7;
const LOCATION_ZOOM = 16;

const reportMarkerIcon = L.icon({
    iconUrl: markerIcon,
    iconRetinaUrl: markerIconRetina,
    shadowUrl: markerShadow,
    iconSize: [25, 41],
    iconAnchor: [12, 41],
    shadowSize: [41, 41],
    popupAnchor: [1, -34]
});

export function createReportMap(container, options = {}) {
    const english = document.documentElement.lang === 'en';
    const t = (ar, en) => english ? en : ar;
    const {
        onChange = () => {},
        onError = () => {},
        readOnly = false,
        latitude = null,
        longitude = null
    } = options;

    let marker = null;
    let locating = false;
    let destroyed = false;
    let locationRequest = 0;

    const map = L.map(container, {
        zoomControl: false,
        attributionControl: true,
        scrollWheelZoom: false
    }).setView(DEFAULT_CENTER, DEFAULT_ZOOM);
    L.control.zoom({zoomInTitle:t('تكبير الخريطة','Zoom in'),zoomOutTitle:t('تصغير الخريطة','Zoom out')}).addTo(map);
    const mapElement = map.getContainer();
    mapElement.setAttribute('role','region');
    mapElement.setAttribute('aria-label',t('خريطة موقع البلاغ','Report location map'));
    const help = document.createElement('p');
    help.id = mapElement.id + '-keyboard-help';
    help.className = 'report-map-keyboard-help';
    help.textContent = readOnly
        ? t('يمكنك استخدام الأسهم لتحريك الخريطة وأزرار التكبير لتغيير المقياس.','Use arrow keys to pan and the zoom buttons to change scale.')
        : t('استخدم الأسهم لتحريك الخريطة، ثم اضغط Enter لتحديد مركزها موقعًا للبلاغ.','Use arrow keys to pan, then press Enter to select the map center as the report location.');
    mapElement.before(help);
    mapElement.setAttribute('aria-describedby',help.id);
    function selectMapCenter(event) {
        if (readOnly || destroyed || event.target !== mapElement || event.key !== 'Enter') return;
        event.preventDefault();
        locationRequest++;
        const position = map.getCenter().wrap();
        setLocation(position.lat,position.lng,false);
    }
    mapElement.addEventListener('keydown',selectMapCenter);

    L.tileLayer(
        'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            maxZoom: 19,
            attribution:
                '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }
    ).addTo(map);

    function validCoordinates(lat, lng) {
        if (
            lat === null || lng === null ||
            lat === undefined || lng === undefined ||
            String(lat).trim() === '' ||
            String(lng).trim() === ''
        ) {
            return false;
        }

        lat = Number(lat);
        lng = Number(lng);

        return Number.isFinite(lat) &&
            Number.isFinite(lng) &&
            lat >= -90 && lat <= 90 &&
            lng >= -180 && lng <= 180;
    }

    function getLocation() {
        if (!marker) return null;

        const position = marker.getLatLng();

        return {
            latitude: Number(position.lat.toFixed(7)),
            longitude: Number(position.lng.toFixed(7))
        };
    }

    function notifyChange() {
        onChange(getLocation());
    }

    function setLocation(lat, lng, center = true) {
        if (destroyed) return false;

        if (!validCoordinates(lat, lng)) {
            onError(t("الإحداثيات الجغرافية غير صالحة.", "The geographic coordinates are invalid."));
            return false;
        }

        const position = [Number(lat), Number(lng)];

        if (marker) {
            marker.setLatLng(position);
        } else {
            marker = L.marker(position, {
                icon: reportMarkerIcon,
                draggable: !readOnly,
                autoPan: !readOnly
            }).addTo(map);

            if (!readOnly) {
                marker.on('dragstart', () => { locationRequest++; });
                marker.on('dragend', () => {
                    const current = marker.getLatLng();
                    const wrapped = current.wrap();

                    marker.setLatLng(wrapped);
                    notifyChange();
                });
            }
        }

        if (center) {
            map.setView(position, LOCATION_ZOOM);
        }

        notifyChange();

        return true;
    }

    function clearLocation() {
        if (readOnly || destroyed) return;

        locationRequest++;

        if (marker) {
            marker.remove();
            marker = null;
        }

        map.setView(DEFAULT_CENTER, DEFAULT_ZOOM);

        notifyChange();
    }

    function locate() {
        if (readOnly || destroyed || locating) {
            return Promise.resolve(null);
        }

        if (!window.isSecureContext) {
            onError(t("تحديد الموقع يتطلب اتصالًا آمنًا HTTPS.", "Location access requires a secure HTTPS connection."));
            return Promise.resolve(null);
        }

        if (!navigator.geolocation) {
            onError(t("متصفحك لا يدعم تحديد الموقع الجغرافي.", "Your browser does not support geolocation."));
            return Promise.resolve(null);
        }

        locating = true;

        const requestId = ++locationRequest;

        return new Promise(resolve => {
            navigator.geolocation.getCurrentPosition(
                position => {
                    locating = false;

                    if (
                        destroyed ||
                        requestId !== locationRequest
                    ) {
                        resolve(null);
                        return;
                    }

                    const { latitude, longitude, accuracy } =
                        position.coords;

                    const success = setLocation(
                        latitude,
                        longitude
                    );

                    resolve(success ? {
                        ...getLocation(),
                        accuracy: Math.round(accuracy)
                    } : null);
                },

                error => {
                    locating = false;

                    if (
                        destroyed ||
                        requestId !== locationRequest
                    ) {
                        resolve(null);
                        return;
                    }

                    const errors = {
                        1: t("تم رفض صلاحية الوصول إلى الموقع. يمكنك تحديده يدويًا.", "Location access was denied. You can select a location manually."),
                        2: t("تعذر تحديد موقعك الحالي.", "Unable to determine your current location."),
                        3: t("استغرقت عملية تحديد الموقع وقتًا طويلًا.", "The location request timed out.")
                    };

                    onError(
                        errors[error.code] ||
                        t("تعذر الحصول على موقعك الجغرافي.", "Unable to obtain your location.")
                    );

                    resolve(null);
                },

                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 60000
                }
            );
        });
    }

    function refresh() {
        if (destroyed) return;

        requestAnimationFrame(() => {
            if (!destroyed) {
                map.invalidateSize({
                    pan: false
                });
            }
        });
    }

    function destroy() {
        if (destroyed) return;

        destroyed = true;
        locationRequest++;

        mapElement.removeEventListener('keydown',selectMapCenter);
        help.remove();
        map.remove();
        marker = null;
    }

    if (!readOnly) {
        map.on('click', event => {
            locationRequest++;

            const position = event.latlng.wrap();

            setLocation(
                position.lat,
                position.lng,
                false
            );
        });
    }

    if (validCoordinates(latitude, longitude)) {
        setLocation(latitude, longitude);
    }

    return {
        setLocation,
        getLocation,
        clearLocation,
        locate,
        refresh,
        destroy
    };
}
