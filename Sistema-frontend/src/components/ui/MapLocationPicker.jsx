import React, { useEffect } from 'react';
import { MapContainer, TileLayer, Marker, useMap, useMapEvents } from 'react-leaflet';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Fix for default marker icons in React-Leaflet
import iconUrl from 'leaflet/dist/images/marker-icon.png';
import iconRetinaUrl from 'leaflet/dist/images/marker-icon-2x.png';
import shadowUrl from 'leaflet/dist/images/marker-shadow.png';

const defaultIcon = new L.Icon({
  iconUrl,
  iconRetinaUrl,
  shadowUrl,
  iconSize: [25, 41],
  iconAnchor: [12, 41],
  popupAnchor: [1, -34],
  tooltipAnchor: [16, -28],
  shadowSize: [41, 41]
});

L.Marker.prototype.options.icon = defaultIcon;

function LocationMarker({ position, setPosition }) {
    useMapEvents({
        click(e) {
            setPosition(e.latlng);
        },
    });

    return position === null ? null : (
        <Marker position={position} draggable eventHandlers={{
            dragend(e) { setPosition(e.target.getLatLng()); },
        }} />
    );
}

const tieneCoordsValidas = (lat, lng) => {
    const la = parseFloat(lat);
    const ln = parseFloat(lng);
    return Number.isFinite(la) && Number.isFinite(ln) && Math.abs(la) <= 90 && Math.abs(ln) <= 180;
};

function SyncMapPosition({ lat, lng }) {
    const map = useMap();
    useEffect(() => {
        if (lat != null && lng != null) map.setView([lat, lng], Math.max(map.getZoom(), 16));
    }, [map, lat, lng]);
    useEffect(() => {
        const observer = new ResizeObserver(() => map.invalidateSize());
        observer.observe(map.getContainer());
        return () => observer.disconnect();
    }, [map]);
    return null;
}

export default function MapLocationPicker({ latitud, longitud, onChange }) {
    // Default to Cochabamba roughly if no coords
    const initialPos = tieneCoordsValidas(latitud, longitud) ? { lat: parseFloat(latitud), lng: parseFloat(longitud) } : { lat: -17.3960, lng: -66.1534 };

    const position = tieneCoordsValidas(latitud, longitud) ? initialPos : null;
    const setPosition = ({ lat, lng }) => onChange(
        Number(lat.toFixed(7)), Number(L.Util.wrapNum(lng, [-180, 180]).toFixed(7))
    );

    return (
        <div className="w-full h-64 rounded-xl overflow-hidden border border-white/10 shadow-inner mt-4 z-0">
            <MapContainer 
                center={initialPos} 
                zoom={tieneCoordsValidas(latitud, longitud) ? 16 : 6}
                style={{ height: '100%', width: '100%' }}
                scrollWheelZoom={true}
            >
                <TileLayer
                    url="https://tile.openstreetmap.org/{z}/{x}/{y}.png"
                    attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OSM</a>'
                />
                <LocationMarker position={position} setPosition={setPosition} />
                <SyncMapPosition lat={position?.lat} lng={position?.lng} />
            </MapContainer>
        </div>
    );
}
