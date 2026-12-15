import type { Feature, FeatureCollection } from 'geojson';
import L from 'leaflet';
import type { Layer, PathOptions } from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { useEffect, useMemo, useState } from 'react';
import { GeoJSON, MapContainer, useMap } from 'react-leaflet';
import { boundaries } from '@/routes/dashboard';
import type { DashboardDistrict, DashboardDun } from '@/types';

type Props = {
    districts: DashboardDistrict[];
    duns: DashboardDun[];
};

type Shapes = { duns: FeatureCollection; pdms: FeatureCollection };

const codeOf = (feature?: Feature) => String(feature?.properties?.code ?? '');

const load = async (layer: 'duns' | 'pdms'): Promise<FeatureCollection> => {
    const response = await fetch(boundaries.url(layer), {
        headers: { Accept: 'application/geo+json' },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        throw new Error(`Gagal memuat sempadan (${response.status})`);
    }

    return (await response.json()) as FeatureCollection;
};

/** Zooms to the P.171 shapes once they are on the map. */
function FitToShapes({ shapes }: { shapes: FeatureCollection }) {
    const map = useMap();

    useEffect(() => {
        const bounds = L.geoJSON(shapes).getBounds();

        if (bounds.isValid()) {
            map.fitBounds(bounds, { padding: [12, 12] });
        }
    }, [map, shapes]);

    return null;
}

/**
 * The P.171 map: the 26 polling districts shaded by unique voters reached, in the colour of their DUN, with
 * the 3 DUN outlines on top. There is no street map underneath, so the browser contacts no other server.
 */
export default function CoverageMap({ districts, duns }: Props) {
    const [shapes, setShapes] = useState<Shapes | null>(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => {
        let cancelled = false;

        Promise.all([load('pdms'), load('duns')])
            .then(([pdms, dunShapes]) => {
                if (!cancelled) {
                    setShapes({ pdms, duns: dunShapes });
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
    const dunByCode = useMemo(
        () => new Map(duns.map((dun) => [dun.code, dun])),
        [duns],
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
            weight: 1,
            fillColor: district?.color ?? '#6b7280',
            fillOpacity:
                district && district.reached > 0 ? 0.2 + 0.7 * share : 0.06,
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
                className="h-[28rem] w-full rounded-lg border bg-muted/30"
                center={[6.03, 116.2]}
                zoom={11}
                scrollWheelZoom={false}
                attributionControl={false}
            >
                <FitToShapes shapes={shapes.pdms} />
                <GeoJSON
                    key={version}
                    data={shapes.pdms}
                    style={districtStyle}
                    onEachFeature={describe}
                />
                <GeoJSON
                    data={shapes.duns}
                    interactive={false}
                    style={(feature) => ({
                        color:
                            dunByCode.get(codeOf(feature))?.color ?? '#374151',
                        weight: 3,
                        fill: false,
                    })}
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
                <li className="text-muted-foreground">
                    Warna lebih pekat: lebih ramai pengundi dicapai.
                </li>
            </ul>
        </div>
    );
}
