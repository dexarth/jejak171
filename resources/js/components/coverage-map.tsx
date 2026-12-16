import type { Feature, FeatureCollection } from 'geojson';
import L from 'leaflet';
import type { Layer, PathOptions } from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { useEffect, useMemo, useState } from 'react';
import { GeoJSON, MapContainer, TileLayer, useMap } from 'react-leaflet';
import { boundaries } from '@/routes/dashboard';
import type { DashboardDistrict, DashboardDun } from '@/types';

type Props = {
    districts: DashboardDistrict[];
    duns: DashboardDun[];
};

const codeOf = (feature?: Feature) => String(feature?.properties?.code ?? '');

const load = async (layer: 'pdms'): Promise<FeatureCollection> => {
    const response = await fetch(boundaries.url(layer), {
        headers: { Accept: 'application/geo+json' },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        throw new Error(`Gagal memuat sempadan (${response.status})`);
    }

    return (await response.json()) as FeatureCollection;
};

/** How far the map may be zoomed out from the view that fits all of P.171, and how far in. */
const ZOOM_OUT_STEPS = 1;
const ZOOM_IN_STEPS = 3;

/**
 * Zooms to the P.171 shapes once they are on the map, then limits the zoom to a useful range around that view:
 * one step out still shows the whole parliament seat in its surroundings, and three steps in is the detail of a single
 * polling district. Panning is held near the seat too, so nobody scrolls off to another country.
 */
function FitToShapes({ shapes }: { shapes: FeatureCollection }) {
    const map = useMap();

    useEffect(() => {
        const bounds = L.geoJSON(shapes).getBounds();

        if (!bounds.isValid()) {
            return;
        }

        const padding = L.point(12, 12);
        const fitZoom = map.getBoundsZoom(bounds, false, padding);

        map.setMinZoom(fitZoom - ZOOM_OUT_STEPS);
        map.setMaxZoom(fitZoom + ZOOM_IN_STEPS);
        map.setMaxBounds(bounds.pad(0.75));
        map.fitBounds(bounds, { padding: [12, 12] });
    }, [map, shapes]);

    return null;
}

/**
 * The P.171 map: the 26 polling districts shaded by unique voters reached, in the colour of their DUN, over a
 * plain grey world map (Esri Light Gray Base, which has no labels). The map tiles are the only thing the browser fetches from another server.
 */
export default function CoverageMap({ districts, duns }: Props) {
    const [shapes, setShapes] = useState<FeatureCollection | null>(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        let cancelled = false;

        load('pdms')
            .then((pdms) => {
                if (!cancelled) {
                    setShapes(pdms);
                }
            })
            .catch(() => !cancelled && setFailed(true));

        return () => {
            cancelled = true;
        };
    }, []);

    const byCode = useMemo(
        () => new Map(districts.map((district) => [district.code, district])),
        [districts],
    );
    const max = Math.max(1, ...districts.map((district) => district.reached));

    // The shaded layer must be rebuilt when the numbers change, because Leaflet styles a layer once.
    const version = districts
        .map((district) => `${district.code}:${district.reached}`)
        .join('|');

    if (failed) {
        return (
            <p className="rounded-lg border p-4 text-sm text-muted-foreground">
                Peta tidak dapat dimuatkan. Muat semula halaman.
            </p>
        );
    }

    if (shapes === null) {
        return (
            <div className="flex h-[28rem] items-center justify-center rounded-lg border text-sm text-muted-foreground">
                Memuatkan peta...
            </div>
        );
    }

    const districtStyle = (feature?: Feature): PathOptions => {
        const district = byCode.get(codeOf(feature));
        const share = district ? district.reached / max : 0;

        return {
            color: district?.color ?? '#6b7280',
            weight: 1.5,
            fillColor: district?.color ?? '#6b7280',
            fillOpacity:
                district && district.reached > 0 ? 0.2 + 0.7 * share : 0.1,
        };
    };

    const describe = (feature: Feature, layer: Layer) => {
        const district = byCode.get(codeOf(feature));

        if (!district) {
            return;
        }

        const tip = document.createElement('div');
        const title = document.createElement('strong');

        title.textContent = `${district.code} ${district.name}`;
        tip.append(
            title,
            document.createElement('br'),
            `${district.dun_code} ${district.dun_name}`,
            document.createElement('br'),
            `Pengundi dicapai: ${district.reached}`,
            document.createElement('br'),
            `Penerima bantuan: ${district.aid_recipients}`,
        );

        layer.bindTooltip(tip, { sticky: true });
    };

    return (
        <div className="space-y-3">
            <MapContainer
                className="isolate h-[28rem] w-full rounded-lg border"
                center={[6.03, 116.2]}
                zoom={11}
                scrollWheelZoom
                maxBoundsViscosity={1}
            >
                {/* A plain light-grey world map with no labels, so the district shapes stand out. */}
                <TileLayer
                    url="https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}"
                    attribution="Tiles &copy; Esri &mdash; Esri, HERE, Garmin, FAO, NOAA, USGS, &copy; OpenStreetMap contributors"
                    maxNativeZoom={16}
                    maxZoom={19}
                />
                <FitToShapes shapes={shapes} />
                <GeoJSON
                    key={version}
                    data={shapes}
                    style={districtStyle}
                    onEachFeature={describe}
                />
            </MapContainer>

            <ul className="flex flex-wrap gap-x-5 gap-y-2 text-sm">
                {duns.map((dun) => (
                    <li key={dun.code} className="flex items-center gap-2">
                        <span
                            className="size-3 rounded-sm"
                            style={{ backgroundColor: dun.color }}
                        />
                        {dun.code} {dun.name}
                    </li>
                ))}
            </ul>
        </div>
    );
}
