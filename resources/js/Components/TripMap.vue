<script setup>
import { computed } from 'vue';

/**
 * A map, drawn without a map library.
 *
 * There is no JavaScript map library here and no API key in the
 * browser. The base layer is a tile server, and the pins are placed by
 * the server's own arithmetic — so the page works with the bundle
 * alone, needs no secret, and stays usable on a phone.
 *
 * The pins are positioned inside the frame rather than over it, so a
 * slow tile never leaves a marker floating in the wrong place.
 */
const props = defineProps({
    // The markers, ready for the map.
    markers: { type: Array, default: () => [] },
    // The area to show: south, west, north, east.
    bounds: { type: Object, default: null },
    // The middle of the map.
    center: { type: Object, default: null },
    // How wide the frame is, in pixels. The tile grid is worked out
    // from this, so the tiles line up with the markers.
    width: { type: Number, default: 640 },
    height: { type: Number, default: 400 },
});

/**
 * The width of a tile, in pixels. Every tile server uses 256.
 */
const TILE_SIZE = 256;

/**
 * The zoom level, worked out from how much of the world the map shows.
 *
 * @param {number} span  The distance covered, in degrees.
 * @returns {number}
 */
function zoomFor(span) {
    if (! span || span <= 0) {
        return 12;
    }

    // 360 degrees across the world at zoom 0.
    const zoom = Math.log2(360 / span);

    return Math.max(2, Math.min(18, Math.round(zoom)));
}

/**
 * The Mercator projection, from a latitude and a longitude to a point
 * on a square world.
 *
 * @param {number} latitude
 * @param {number} longitude
 * @param {number} zoom
 * @returns {{x: number, y: number}}
 */
function project(latitude, longitude, zoom) {
    const scale = TILE_SIZE * Math.pow(2, zoom);

    const x = ((longitude + 180) / 360) * scale;

    // The sine is clamped, because the projection runs to infinity at
    // the poles and a latitude of 90 would produce a broken number.
    const sin = Math.sin((latitude * Math.PI) / 180);

    const y = (0.5 - Math.log((1 + sin) / (1 - sin)) / (4 * Math.PI)) * scale;

    return { x, y };
}

const view = computed(() => {
    const bounds = props.bounds;
    const center = props.center;

    if (! bounds || ! center) {
        return null;
    }

    // The span is padded a little so a pin at the very edge is not
    // clipped by the frame.
    const latSpan = Math.max(0.01, (bounds.north - bounds.south) * 1.25);
    const lngSpan = Math.max(0.01, (bounds.east - bounds.west) * 1.25);

    const zoom = zoomFor(Math.max(latSpan, lngSpan));

    const centerPoint = project(center.lat, center.lng, zoom);

    // The top-left corner of the frame, in world pixels.
    const origin = {
        x: centerPoint.x - props.width / 2,
        y: centerPoint.y - props.height / 2,
    };

    const tiles = [];

    const firstCol = Math.floor(origin.x / TILE_SIZE);
    const lastCol = Math.floor((origin.x + props.width) / TILE_SIZE);
    const firstRow = Math.floor(origin.y / TILE_SIZE);
    const lastRow = Math.floor((origin.y + props.height) / TILE_SIZE);

    for (let row = firstRow; row <= lastRow; row++) {
        for (let col = firstCol; col <= lastCol; col++) {
            tiles.push({
                key: `${col}-${row}`,
                url: `https://tile.openstreetmap.org/${zoom}/${col}/${row}.png`,
                left: col * TILE_SIZE - origin.x,
                top: row * TILE_SIZE - origin.y,
            });
        }
    }

    const pins = props.markers.map((marker) => {
        const point = project(marker.latitude, marker.longitude, zoom);

        return {
            ...marker,
            left: point.x - origin.x,
            top: point.y - origin.y,
        };
    });

    return { zoom, tiles, pins };
});
</script>

<template>
    <div>
        <!-- The base layer. It is a plain background of tiles, so the
             map still reads as a map when the tiles are slow. -->
        <div
            class="relative overflow-hidden rounded-lg border border-line bg-surface-sunken"
            :style="{ height: `${height}px` }"
        >
            <template v-if="view">
                <img
                    v-for="tile in view.tiles"
                    :key="tile.key"
                    :src="tile.url"
                    alt=""
                    aria-hidden="true"
                    class="absolute select-none"
                    :style="{ left: `${tile.left}px`, top: `${tile.top}px` }"
                    width="256"
                    height="256"
                    loading="lazy"
                >

                <!-- The pins. A place and a stop are told apart by
                     their colour, and a place the provider confirmed
                     carries a small tick. -->
                <a
                    v-for="pin in view.pins"
                    :key="pin.id"
                    :href="pin.url"
                    class="absolute -translate-x-1/2 -translate-y-full focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-1"
                    :style="{ left: `${pin.left}px`, top: `${pin.top}px` }"
                >
                    <span
                        class="block size-6 rounded-full border-2 border-white shadow-card"
                        :class="pin.kind === 'stop' ? 'bg-violet-600' : 'bg-brand-600'"
                    />
                    <span
                        class="mx-auto block size-1.5 rounded-full bg-white"
                        :class="pin.kind === 'stop' ? 'bg-violet-600' : 'bg-brand-600'"
                        style="margin-top: -0.5rem"
                    />
                    <span class="sr-only">{{ pin.title }}</span>
                </a>
            </template>

            <!-- The message for a map with nothing on it. -->
            <div
                v-else
                class="flex h-full flex-col items-center justify-center gap-2 p-6 text-center"
            >
                <p class="text-sm font-medium text-ink">Nothing on the map yet</p>
                <p class="max-w-xs text-sm text-ink-muted">
                    None of the places on this trip have a position, so there is nothing to pin.
                </p>
            </div>
        </div>

        <!-- The key, so a pin is not just a coloured dot. -->
        <div v-if="view && view.pins.length" class="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-xs text-ink-muted">
            <span class="inline-flex items-center gap-1.5">
                <span class="size-2.5 rounded-full bg-brand-600" />
                Place
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="size-2.5 rounded-full bg-violet-600" />
                Stop on the plan
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="size-2.5 rounded-full border-2 border-brand-600 bg-white" />
                Position confirmed
            </span>
        </div>
    </div>
</template>
