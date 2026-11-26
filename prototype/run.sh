#!/bin/sh
cd "$(dirname "$0")" && for f in v0_naive v1_read_transaction v2_write_lock v3_version_retry; do php $f.php; done
