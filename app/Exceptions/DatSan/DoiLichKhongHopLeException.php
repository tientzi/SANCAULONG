<?php

namespace App\Exceptions\DatSan;

/** Không đủ điều kiện đổi sân / đổi giờ (quá hạn 4 giờ, sai cơ sở, sai trạng thái...). */
class DoiLichKhongHopLeException extends DatSanException {}
