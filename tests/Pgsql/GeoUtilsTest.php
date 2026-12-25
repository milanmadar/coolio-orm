<?php

namespace Pgsql;

use PHPUnit\Framework\TestCase;
use Milanmadar\CoolioORM\ORM;
use Milanmadar\CoolioORM\Geo;

class GeoUtilsTest extends TestCase
{

    // This method runs before every $this->test*() method runs
    protected function setUp(): void
    {
        ORM::_clearSingleton();
    }

    public function testTransformGeomToSrid2D()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $line = new Geo\Shape2D\LineString([
            new Geo\Shape2D\Point(1, 2),
            new Geo\Shape2D\Point(4, 5),
            new Geo\Shape2D\Point(7, 8)
        ], 4326);

        $lineRegional = Geo\Utils::transformGeomToSrid($line, 32633, $db);
        $this->assertInstanceOf(Geo\Shape2D\LineString::class, $lineRegional);
        $this->assertEquals(32633, $lineRegional->getSRID());
    }

    public function testTransformGeomToSrid3D()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $line = new Geo\ShapeZ\LineStringZ([
            new Geo\ShapeZ\PointZ(1, 2, 3),
            new Geo\ShapeZ\PointZ(4, 5, 6),
            new Geo\ShapeZ\PointZ(7, 8, 9)
        ], 4326);


        $lineRegional = Geo\Utils::transformGeomToSrid($line, 32633, $db);
        $this->assertInstanceOf(Geo\ShapeZ\LineStringZ::class, $lineRegional);
        $this->assertEquals(32633, $lineRegional->getSRID());
    }

    public function testGetDistanceInMeters()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $p1 = new Geo\Shape2D\Point(448250, 5302850, 32631);
        $p2 = new Geo\Shape2D\Point(448350, 5302850, 32631);

        $dist = Geo\Utils::getDistanceInMeters($p1, $p2, $db, 0);
        $this->assertEquals(100, $dist);
    }

    public function testGetClosestPoint2D()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 32631;
        $line = new Geo\Shape2D\LineString([
            new Geo\Shape2D\Point(0, 0, $srid),
            new Geo\Shape2D\Point(100, 100, $srid),
        ]);
        $point = new Geo\Shape2D\Point(0, 100, $srid);

        $snappedPoint = Geo\Utils::getClosestPoint($line, $point, $db);
        $this->assertEquals(50, (int)$snappedPoint->getX());
        $this->assertEquals(50, (int)$snappedPoint->gety());
        $this->assertEquals($srid, $snappedPoint->getSRID());
    }

    public function testgetLength_fromPointInLine_tillEndOfLine_InMeter_2d()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 4326;
        $point = new Geo\Shape2D\Point(5, 5, $srid);
        $line = new Geo\Shape2D\LineString([
            new Geo\Shape2D\Point(0, 0, $srid),
            new Geo\Shape2D\Point(10, 10, $srid),
        ]);

        $length = Geo\Utils::getLength_fromPointInLine_tillEndOfLine_InMeter($line, $point, 'end', $db, 0);
        $this->assertEquals(781106, $length);
    }

    public function testgetLength_fromPointInLine_tillEndOfLine_InMeter_MultilineConnected2d()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 4326;
        $point = new Geo\Shape2D\Point(5, 5, $srid);
        $line1 = new Geo\Shape2D\LineString([
            new Geo\Shape2D\Point(0, 0, $srid),
            new Geo\Shape2D\Point(10, 10, $srid),
        ]);
        $line2 = new Geo\Shape2D\LineString([
            new Geo\Shape2D\Point(10, 10, $srid),
            new Geo\Shape2D\Point(20, 20, $srid),
        ]);
        $multiline = new Geo\Shape2D\MultiLineString([
            $line1,
            $line2,
        ]);

        $length = Geo\Utils::getLength_fromPointInLine_tillEndOfLine_InMeter($multiline, $point, 'end', $db, 0);
        $this->assertEquals(2322963, $length);
    }

    public function testgetLength_fromPointInLine_tillEndOfLine_InMeter_MultilineDisconnected2d()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 4326;
        $point = new Geo\Shape2D\Point(5, 5, $srid);
        $line1 = new Geo\Shape2D\LineString([
            new Geo\Shape2D\Point(0, 0, $srid),
            new Geo\Shape2D\Point(10, 10, $srid),
        ]);
        $line2 = new Geo\Shape2D\LineString([
            new Geo\Shape2D\Point(11, 11, $srid),
            new Geo\Shape2D\Point(20, 20, $srid),
        ]);
        $multiline = new Geo\Shape2D\MultiLineString([
            $line1,
            $line2,
        ]);

        $length = Geo\Utils::getLength_fromPointInLine_tillEndOfLine_InMeter($multiline, $point, 'end', $db, 0);
        $this->assertEquals(781106, $length);
    }

    public function testgetLength_fromPointInLine_tillEndOfLine_InMeter_MultilineConnected3D()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 32633; // meters already

        // A line starting at 500m elevation and ending at 1500m elevation
        // Horizontal distance is exactly 1000m (on the Y axis)
        // Vertical distance is exactly 1000m (Z axis)
        $line1 = new Geo\ShapeZ\LineStringZ([
            new Geo\ShapeZ\PointZ(600000, 5000000, 500, $srid),
            new Geo\ShapeZ\PointZ(600000, 5001000, 1500, $srid),
        ]);
        $line2 = new Geo\ShapeZ\LineStringZ([
            new Geo\ShapeZ\PointZ(600000, 5001000, 1500, $srid),
            new Geo\ShapeZ\PointZ(600000, 5002000, 2500, $srid),
        ]);
        $multiline = new Geo\ShapeZ\MultiLineStringZ([
            $line1,
            $line2,
        ], $srid);

        // Midpoint: 2D-wise it's halfway (500m horizontally), 3D-wise it's at 1000m elevation
        $point = new Geo\ShapeZ\PointZ(600000, 5000500, 1000, $srid);

        $length = Geo\Utils::getLength_fromPointInLine_tillEndOfLine_InMeter($multiline, $point, 'end', $db, 2);

        $this->assertEquals(2121.32, $length);
    }

    public function testgetLength_fromPointInLine_tillEndOfLine_InMeter_MultilineDisconnected3D()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 32633; // meters already

        // A line starting at 500m elevation and ending at 1500m elevation
        // Horizontal distance is exactly 1000m (on the Y axis)
        // Vertical distance is exactly 1000m (Z axis)
        $line1 = new Geo\ShapeZ\LineStringZ([
            new Geo\ShapeZ\PointZ(600000, 5000000, 500, $srid),
            new Geo\ShapeZ\PointZ(600000, 5001000, 1500, $srid),
        ]);
        $line2 = new Geo\ShapeZ\LineStringZ([
            new Geo\ShapeZ\PointZ(600500, 5006000, 1500, $srid),
            new Geo\ShapeZ\PointZ(600500, 5007000, 2500, $srid),
        ]);
        $multiline = new Geo\ShapeZ\MultiLineStringZ([
            $line1,
            $line2,
        ], $srid);

        // Midpoint: 2D-wise it's halfway (500m horizontally), 3D-wise it's at 1000m elevation
        $point = new Geo\ShapeZ\PointZ(600000, 5000500, 1000, $srid);

        $length = Geo\Utils::getLength_fromPointInLine_tillEndOfLine_InMeter($multiline, $point, 'end', $db, 2);

        $this->assertEquals(707.11, $length);
    }

    public function testgetLength_fromPointInLine_tillEndOfLine_InMeter_3D()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 32633; // meters already

        // A line starting at 500m elevation and ending at 1500m elevation
        // Horizontal distance is exactly 1000m (on the Y axis)
        // Vertical distance is exactly 1000m (Z axis)
        $line = new Geo\ShapeZ\LineStringZ([
            new Geo\ShapeZ\PointZ(600000, 5000000, 500, $srid),
            new Geo\ShapeZ\PointZ(600000, 5001000, 1500, $srid),
        ]);

        // Midpoint: 2D-wise it's halfway (500m horizontally), 3D-wise it's at 1000m elevation
        $point = new Geo\ShapeZ\PointZ(600000, 5000500, 1000, $srid);

        $length = Geo\Utils::getLength_fromPointInLine_tillEndOfLine_InMeter($line, $point, 'end', $db, 2);

        $this->assertEquals(707.11, $length);
    }

    public function testgetLength_fromPointInLine_tillEndOfLine_InMeter_3d_wgs84()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 4326;

        $line = new Geo\ShapeZ\LineStringZ([
            new Geo\ShapeZ\PointZ(0.0, 0.0, 500, $srid),
            new Geo\ShapeZ\PointZ(0.0, 0.01, 1500, $srid),
        ]);

        // midpoint
        $point = new Geo\ShapeZ\PointZ(0.0, 0.005, 1000, $srid);

        $length = Geo\Utils::getLength_fromPointInLine_tillEndOfLine_InMeter($line, $point, 'end', $db, 1);

        $this->assertEquals(745.8, $length);
    }

    public function testGetClosestPointZM()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 32631;
        $line = new Geo\ShapeZM\LineStringZM([
            new Geo\ShapeZM\PointZM(0, 0, 0, 1111, $srid),
            new Geo\ShapeZM\PointZM(100, 100, 100, 2222, $srid),
        ]);
        $point = new Geo\ShapeZM\PointZM(0, 100, 100, 3333, $srid);

        $snappedPoint = Geo\Utils::getClosestPoint($line, $point, $db);
        $this->assertEquals(50, (int)$snappedPoint->getX());
        $this->assertEquals(50, (int)$snappedPoint->getY());
        $this->assertEquals(50, (int)$snappedPoint->getZ());
        $this->assertEquals($srid, $snappedPoint->getSRID());
    }

    public function test3DTo2D()
    {
        $ewktIn = "SRID=4326;GEOMETRYCOLLECTION Z (" .
            "POINT Z (10 20 30), " .
            "LINESTRING Z (1 2 3, 5 6 7), " .
            "POLYGON Z ((0 0 0, 10 0 0, 10 10 0, 0 0 0), (2 2 0, 4 2 0, 4 4 0, 2 2 0))" .
            ")";
        $geomIn = Geo\Shape2D3D4DFactory::createFromGeoEWKTString($ewktIn);

        $ewktOut = 'SRID=4326;GEOMETRYCOLLECTION(POINT(10.00000000 20.00000000),LINESTRING(1.00000000 2.00000000,5.00000000 6.00000000),POLYGON((0.00000000 0.00000000,10.00000000 0.00000000,10.00000000 10.00000000,0.00000000 0.00000000),(2.00000000 2.00000000,4.00000000 4.00000000,4.00000000 2.00000000,2.00000000 2.00000000)))';

        $geomOut = Geo\Utils::to2D($geomIn);

        $this->assertEquals($ewktOut, $geomOut->toEWKT());
    }

    public function test4DTo3D()
    {
        $ewktIn = "SRID=4326;GEOMETRYCOLLECTION ZM (" .
            "POINT ZM (10 20 30 40), " .
            "LINESTRING ZM (1 2 3 4, 5 6 7 8), " .
            "POLYGON ZM ((0 0 0 0, 10 0 0 0, 10 10 0 0, 0 0 0 0), (2 2 0 0, 4 2 0 0, 4 4 0 0, 2 2 0 0))" .
            ")";
        $geomIn = Geo\Shape2D3D4DFactory::createFromGeoEWKTString($ewktIn);

        $ewktOut = 'SRID=4326;GEOMETRYCOLLECTION Z(POINT Z(10.00000000 20.00000000 30.00000000),LINESTRING Z(1.00000000 2.00000000 3.00000000,5.00000000 6.00000000 7.00000000),POLYGON Z((0.00000000 0.00000000 0.00000000,10.00000000 0.00000000 0.00000000,10.00000000 10.00000000 0.00000000,0.00000000 0.00000000 0.00000000),(2.00000000 2.00000000 0.00000000,4.00000000 4.00000000 0.00000000,4.00000000 2.00000000 0.00000000,2.00000000 2.00000000 0.00000000)))';

        $geomOut = Geo\Utils::to3D($geomIn);

        $this->assertEquals($ewktOut, $geomOut->toEWKT());
    }

    public function test4DTo2D()
    {
        $ewktIn = "SRID=4326;GEOMETRYCOLLECTION ZM (" .
            "POINT ZM (10 20 30 40), " .
            "LINESTRING ZM (1 2 3 4, 5 6 7 8), " .
            "POLYGON ZM ((0 0 0 0, 10 0 0 0, 10 10 0 0, 0 0 0 0), (2 2 0 0, 4 2 0 0, 4 4 0 0, 2 2 0 0))" .
            ")";
        $geomIn = Geo\Shape2D3D4DFactory::createFromGeoEWKTString($ewktIn);

        $ewktOut = 'SRID=4326;GEOMETRYCOLLECTION(POINT(10.00000000 20.00000000),LINESTRING(1.00000000 2.00000000,5.00000000 6.00000000),POLYGON((0.00000000 0.00000000,10.00000000 0.00000000,10.00000000 10.00000000,0.00000000 0.00000000),(2.00000000 2.00000000,4.00000000 4.00000000,4.00000000 2.00000000,2.00000000 2.00000000)))';

        $geomOut = Geo\Utils::to2D($geomIn);

        $this->assertEquals($ewktOut, $geomOut->toEWKT());
    }

    public function test2DTo3D()
    {
        $ewktIn = "SRID=4326;GEOMETRYCOLLECTION (" .
            "POINT (10 20), " .
            "LINESTRING (1 2, 5 6), " .
            "POLYGON ((0 0, 10 0, 10 10, 0 0), (2 2, 4 2, 4 4, 2 2))" .
            ")";
        $geomIn = Geo\Shape2D3D4DFactory::createFromGeoEWKTString($ewktIn);

        $ewktOut = 'SRID=4326;GEOMETRYCOLLECTION Z(POINT Z(10.00000000 20.00000000 100.00000000),LINESTRING Z(1.00000000 2.00000000 100.00000000,5.00000000 6.00000000 100.00000000),POLYGON Z((0.00000000 0.00000000 100.00000000,10.00000000 0.00000000 100.00000000,10.00000000 10.00000000 100.00000000,0.00000000 0.00000000 100.00000000),(2.00000000 2.00000000 100.00000000,4.00000000 4.00000000 100.00000000,4.00000000 2.00000000 100.00000000,2.00000000 2.00000000 100.00000000)))';

        $geomOut = Geo\Utils::to3D($geomIn, 100);

        $this->assertEquals($ewktOut, $geomOut->toEWKT());
    }

    public function test3DTo4D()
    {
        $ewktIn = "SRID=4326;GEOMETRYCOLLECTION Z (" .
            "POINT Z (10 20 30), " .
            "LINESTRING Z (1 2 3, 5 6 7), " .
            "POLYGON Z ((0 0 0, 10 0 0, 10 10 0, 0 0 0), (2 2 0, 4 2 0, 4 4 0, 2 2 0))" .
            ")";
        $geomIn = Geo\Shape2D3D4DFactory::createFromGeoEWKTString($ewktIn);

        $ewktOut = 'SRID=4326;GEOMETRYCOLLECTION ZM(POINT ZM(10.00000000 20.00000000 30.00000000 100.00000000),LINESTRING ZM(1.00000000 2.00000000 3.00000000 100.00000000,5.00000000 6.00000000 7.00000000 100.00000000),POLYGON ZM((0.00000000 0.00000000 0.00000000 100.00000000,10.00000000 0.00000000 0.00000000 100.00000000,10.00000000 10.00000000 0.00000000 100.00000000,0.00000000 0.00000000 0.00000000 100.00000000),(2.00000000 2.00000000 0.00000000 100.00000000,4.00000000 4.00000000 0.00000000 100.00000000,4.00000000 2.00000000 0.00000000 100.00000000,2.00000000 2.00000000 0.00000000 100.00000000)))';

        $geomOut = Geo\Utils::to4D($geomIn, 100, 100);

        $this->assertEquals($ewktOut, $geomOut->toEWKT());
    }

    public function test2DTo4D()
    {
        $ewktIn = "SRID=4326;GEOMETRYCOLLECTION (" .
            "POINT (10 20), " .
            "LINESTRING (1 2, 5 6), " .
            "POLYGON ((0 0, 10 0, 10 10, 0 0), (2 2, 4 2, 4 4, 2 2))" .
            ")";
        $geomIn = Geo\Shape2D3D4DFactory::createFromGeoEWKTString($ewktIn);

        $ewktOut = 'SRID=4326;GEOMETRYCOLLECTION ZM(POINT ZM(10.00000000 20.00000000 50.00000000 100.00000000),LINESTRING ZM(1.00000000 2.00000000 50.00000000 100.00000000,5.00000000 6.00000000 50.00000000 100.00000000),POLYGON ZM((0.00000000 0.00000000 50.00000000 100.00000000,10.00000000 0.00000000 50.00000000 100.00000000,10.00000000 10.00000000 50.00000000 100.00000000,0.00000000 0.00000000 50.00000000 100.00000000),(2.00000000 2.00000000 50.00000000 100.00000000,4.00000000 4.00000000 50.00000000 100.00000000,4.00000000 2.00000000 50.00000000 100.00000000,2.00000000 2.00000000 50.00000000 100.00000000)))';

        $geomOut = Geo\Utils::to4D($geomIn, 50, 100);

        $this->assertEquals($ewktOut, $geomOut->toEWKT());
    }

    public function testGetLengthInMeters(): void
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 4326;
        $p1 = new Geo\ShapeZ\PointZ(16.37305556, 48.20847222, 500, $srid);
        $p2 = new Geo\ShapeZ\PointZ(16.37305556, 48.21746485, 1500, $srid);
        $line = new Geo\ShapeZ\LineStringZ([$p1, $p2], $srid);

        $dist   = Geo\Utils::getDistanceInMeters($p1, $p2, $db, 0);
        $length = Geo\Utils::getLengthInMeter($line, $db, 0);

        $this->assertEquals($length, $dist);
    }

    public function testGetUtmSridFromWGS()
    {
        $wgsLat = 47.50886240725931;
        $wgsLon = 19.097313859607482;
        $regionalSrid = Geo\Utils::getUtmSridFromWGS($wgsLon, $wgsLat);
        $this->assertEquals(32634, $regionalSrid);
    }

    public function testGetBoundingPolygon_Polygon()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 4326;
        $geom = new Geo\ShapeZM\LineStringZM([
            new Geo\ShapeZM\PointZM(10.0, 47.0, 700, 1792854692, $srid),
            new Geo\ShapeZM\PointZM(10.1, 47.1, 800, 1792854700, $srid),
            new Geo\ShapeZM\PointZM(10.2, 47.05, 750, 1792854710, $srid),
        ], $srid);

        $bbox = Geo\Utils::getBoundingPolygon($geom, $db);

        $this->assertInstanceOf(Geo\Shape2D\Polygon::class, $bbox);
    }

    public function testGetBoundingPolygon_nonPolygonable_Point()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 4326;
        $geom = new Geo\ShapeZM\LineStringZM([
            new Geo\ShapeZM\PointZM(10.350817103669389, 47.66494244889441, 724.8205089135162, 1792854692, $srid),
            new Geo\ShapeZM\PointZM(10.350817100945616, 47.664942450080375, 724.8205089135162, 1792854698, $srid),
        ], $srid);

        $bbox = Geo\Utils::getBoundingPolygon($geom, $db);

        $this->assertInstanceOf(Geo\Shape2D\Polygon::class, $bbox);
    }

    public function testGetBoundingPolygon_nonPolygonable_LineString()
    {
        $db = ORM::instance()->getDbByUrl($_ENV['DB_POSTGRES_DB1']);

        $srid = 4326;
        $geom = new Geo\ShapeZM\LineStringZM([
            new Geo\ShapeZM\PointZM(14.48601061287719, 49.064690133057034, 403.7716779938832, 1792916468, $srid),
            new Geo\ShapeZM\PointZM(14.48601061299826, 49.064690134679005, 403.7716779938832, 1792916474, $srid),
        ], $srid);

        $bbox = Geo\Utils::getBoundingPolygon($geom, $db);

        $this->assertInstanceOf(Geo\Shape2D\Polygon::class, $bbox);
    }
}