"""Rebuilds p171_duns.geojson and p171_pdms.geojson from ElectionData.MY's public Sabah 2019 boundary files.

Needs: python, geopandas, pyarrow, fsspec, aiohttp (pip install geopandas pyarrow fsspec aiohttp). Run from this folder:  python build_p171_boundaries.py
Only the code is kept on each shape. Names come from our own database, and the map joins by code.
The app never calls ElectionData.MY: these two committed files are all it reads.
"""

import geopandas as gpd

DUN_URL = "https://lake.electiondata.my/maps/delimitations/sabah_2019_dun.parquet"
PDM_URL = "https://lake.electiondata.my/maps/subdivisions/sabah_2019_dm.parquet"


def build(url, parlimen_column, code_column, out_file, expected):
    frame = gpd.read_parquet(url)
    frame = frame[frame[parlimen_column] == "P.171"].copy()

    if len(frame) != expected:
        raise SystemExit(f"{out_file}: expected {expected} shapes for P.171, found {len(frame)}")

    out = frame.rename(columns={code_column: "code"})[["code", "geometry"]].sort_values("code")
    out.to_file(out_file, driver="GeoJSON", COORDINATE_PRECISION=5)  # 5 decimals is about 1 metre
    print(f"{out_file}: {len(out)} shapes")


build(DUN_URL, "code_parlimen", "code_dun", "p171_duns.geojson", 3)
build(PDM_URL, "code_parlimen", "code_dm", "p171_pdms.geojson", 26)
