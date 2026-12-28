-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: inkluskill
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `inkluskill`
--

/*!40000 DROP DATABASE IF EXISTS `inkluskill`*/;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `inkluskill` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `inkluskill`;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dokumen_slb`
--

DROP TABLE IF EXISTS `dokumen_slb`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `dokumen_slb` (
  `id_dokumen` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_sekolah` int(10) unsigned NOT NULL,
  `jenis_dokumen` varchar(100) NOT NULL,
  `path_file` varchar(255) DEFAULT NULL,
  `status` enum('belum','uploaded','disetujui','ditolak') NOT NULL DEFAULT 'belum',
  `catatan` text DEFAULT NULL,
  `uploaded_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id_dokumen`),
  KEY `dokumen_slb_id_sekolah_foreign` (`id_sekolah`),
  CONSTRAINT `dokumen_slb_id_sekolah_foreign` FOREIGN KEY (`id_sekolah`) REFERENCES `sekolah` (`id_sekolah`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dokumen_slb`
--

LOCK TABLES `dokumen_slb` WRITE;
/*!40000 ALTER TABLE `dokumen_slb` DISABLE KEYS */;
/*!40000 ALTER TABLE `dokumen_slb` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `guru_siswa`
--

DROP TABLE IF EXISTS `guru_siswa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `guru_siswa` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_guru` int(10) unsigned NOT NULL,
  `id_siswa` int(10) unsigned NOT NULL,
  `tahun_ajaran` varchar(10) NOT NULL,
  `is_aktif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_guru_siswa` (`id_guru`,`id_siswa`,`tahun_ajaran`),
  KEY `guru_siswa_id_siswa_foreign` (`id_siswa`),
  CONSTRAINT `guru_siswa_id_guru_foreign` FOREIGN KEY (`id_guru`) REFERENCES `users` (`id_user`) ON DELETE CASCADE,
  CONSTRAINT `guru_siswa_id_siswa_foreign` FOREIGN KEY (`id_siswa`) REFERENCES `siswa_abk` (`id_siswa`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `guru_siswa`
--

LOCK TABLES `guru_siswa` WRITE;
/*!40000 ALTER TABLE `guru_siswa` DISABLE KEYS */;
INSERT INTO `guru_siswa` VALUES (1,1,1,'2024/2025',1),(2,1,2,'2024/2025',1),(3,2,3,'2024/2025',1),(4,7,5,'2026/2027',1),(5,7,6,'2026/2027',1);
/*!40000 ALTER TABLE `guru_siswa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kategori_disabilitas`
--

DROP TABLE IF EXISTS `kategori_disabilitas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kategori_disabilitas` (
  `id_kategori` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(50) NOT NULL,
  `deskripsi` varchar(255) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `uq_kategori_nama` (`nama`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kategori_disabilitas`
--

LOCK TABLES `kategori_disabilitas` WRITE;
/*!40000 ALTER TABLE `kategori_disabilitas` DISABLE KEYS */;
INSERT INTO `kategori_disabilitas` VALUES (1,'Tunarungu','Hambatan pendengaran','aktif'),(2,'Tunagrahita','Hambatan intelektual','aktif'),(3,'Tunadaksa','Hambatan fisik/motorik','aktif'),(4,'Tunanetra','Hambatan penglihatan','aktif'),(5,'Autisme','Gangguan spektrum autisme','aktif'),(6,'Down Syndrome','Sindrom down','aktif'),(7,'Lainnya','Kategori lainnya','aktif');
/*!40000 ALTER TABLE `kategori_disabilitas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keterampilan`
--

DROP TABLE IF EXISTS `keterampilan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `keterampilan` (
  `id_keterampilan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_keterampilan` varchar(100) NOT NULL,
  `kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_keterampilan`),
  UNIQUE KEY `uq_nama_keterampilan` (`nama_keterampilan`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keterampilan`
--

LOCK TABLES `keterampilan` WRITE;
/*!40000 ALTER TABLE `keterampilan` DISABLE KEYS */;
INSERT INTO `keterampilan` VALUES (1,'Menjahit','Kerajinan','Menjahit pakaian dan aksesori','aktif','2026-12-22 21:15:15'),(2,'Tata Boga','Kuliner','Memasak dan mengolah makanan','aktif','2026-12-22 21:15:15'),(3,'Sablon','Kerajinan','Mencetak desain pada kain','aktif','2026-12-22 21:15:15'),(4,'Pertukangan','Konstruksi','Membuat furniture kayu','aktif','2026-12-22 21:15:15'),(5,'Laundry','Jasa','Mencuci dan menyetrika pakaian','aktif','2026-12-22 21:15:15'),(6,'Berkebun','Pertanian','Menanam dan merawat tanaman','aktif','2026-12-22 21:15:15'),(7,'Pembuatan Kue','Kuliner','Membuat kue dan roti','aktif','2026-12-22 21:15:15'),(8,'Kerajinan Tangan','Kerajinan','Berbagai produk kerajinan','aktif','2026-12-22 21:15:15'),(9,'Komputer Dasar','Teknologi','Mengoperasikan komputer dasar','aktif','2026-12-22 21:15:15'),(10,'Batik','Kerajinan','Membuat kain batik tulis dan cap','aktif','2026-12-22 21:15:15');
/*!40000 ALTER TABLE `keterampilan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `langkah_modul`
--

DROP TABLE IF EXISTS `langkah_modul`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `langkah_modul` (
  `id_langkah` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_modul` int(10) unsigned NOT NULL,
  `urutan` tinyint(4) NOT NULL,
  `judul_langkah` varchar(200) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `tip_guru` text DEFAULT NULL,
  PRIMARY KEY (`id_langkah`),
  KEY `langkah_modul_id_modul_foreign` (`id_modul`),
  CONSTRAINT `langkah_modul_id_modul_foreign` FOREIGN KEY (`id_modul`) REFERENCES `modul_ajar` (`id_modul`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `langkah_modul`
--

LOCK TABLES `langkah_modul` WRITE;
/*!40000 ALTER TABLE `langkah_modul` DISABLE KEYS */;
INSERT INTO `langkah_modul` VALUES (1,1,1,'Mengenal Bagian Mesin','Nama dan fungsi setiap bagian mesin jahit',NULL,'Gunakan gambar besar'),(2,1,2,'Memasang Benang','Cara pasang benang atas dan bawah',NULL,'Lakukan bersama siswa'),(3,1,3,'Jahit Lurus Pertama','Praktik menjahit garis lurus di kain bekas',NULL,'Beri apresiasi saat berhasil'),(4,3,1,'Mengenal Peralatan Dapur','Nama dan fungsi alat masak dasar',NULL,'Tunjukkan alat nyata'),(5,3,2,'Teknik Memotong Bahan','Memotong sayuran dengan aman',NULL,'Awasi ketat, pakai pisau plastik untuk pemula'),(9,7,1,'if else',NULL,NULL,NULL);
/*!40000 ALTER TABLE `langkah_modul` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_aktivitas`
--

DROP TABLE IF EXISTS `log_aktivitas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_aktivitas` (
  `id_log` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(10) unsigned NOT NULL,
  `id_guru` int(10) unsigned NOT NULL,
  `id_keterampilan` int(10) unsigned NOT NULL,
  `id_modul` int(10) unsigned DEFAULT NULL,
  `level_tercapai` enum('belum','dasar','mahir','ahli') NOT NULL,
  `kesiapan_kerja` enum('belum_siap','cukup_siap','siap') NOT NULL DEFAULT 'belum_siap',
  `catatan_guru` text DEFAULT NULL,
  `tanggal_sesi` date NOT NULL,
  `status_validasi` enum('menunggu','tervalidasi','perlu_revisi') NOT NULL DEFAULT 'menunggu',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_log`),
  KEY `log_aktivitas_id_siswa_foreign` (`id_siswa`),
  KEY `log_aktivitas_id_guru_foreign` (`id_guru`),
  KEY `log_aktivitas_id_keterampilan_foreign` (`id_keterampilan`),
  KEY `log_aktivitas_id_modul_foreign` (`id_modul`),
  CONSTRAINT `log_aktivitas_id_guru_foreign` FOREIGN KEY (`id_guru`) REFERENCES `users` (`id_user`),
  CONSTRAINT `log_aktivitas_id_keterampilan_foreign` FOREIGN KEY (`id_keterampilan`) REFERENCES `keterampilan` (`id_keterampilan`),
  CONSTRAINT `log_aktivitas_id_modul_foreign` FOREIGN KEY (`id_modul`) REFERENCES `modul_ajar` (`id_modul`) ON DELETE SET NULL,
  CONSTRAINT `log_aktivitas_id_siswa_foreign` FOREIGN KEY (`id_siswa`) REFERENCES `siswa_abk` (`id_siswa`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_aktivitas`
--

LOCK TABLES `log_aktivitas` WRITE;
/*!40000 ALTER TABLE `log_aktivitas` DISABLE KEYS */;
INSERT INTO `log_aktivitas` VALUES (1,1,1,1,NULL,'dasar','cukup_siap','Farhan mulai mengenal mesin jahit','2026-12-11','tervalidasi','2026-12-22 21:15:15'),(2,1,1,1,NULL,'mahir','siap','Farhan sudah bisa menjahit lurus','2026-12-14','tervalidasi','2026-12-22 21:15:15'),(3,1,1,2,NULL,'dasar','cukup_siap','Farhan mencoba membuat nasi goreng','2026-12-19','tervalidasi','2026-12-22 21:15:15'),(4,2,1,7,NULL,'dasar','belum_siap','Sari antusias membuat cupcake','2026-12-17','tervalidasi','2026-12-22 21:15:15'),(5,3,2,3,NULL,'dasar','cukup_siap','Rizky mencoba teknik sablon dasar','2026-12-20','tervalidasi','2026-12-22 21:15:15'),(7,5,7,5,NULL,'mahir','siap',NULL,'2026-12-23','tervalidasi','2026-12-22 23:47:35'),(8,5,7,1,NULL,'ahli','cukup_siap',NULL,'2026-12-23','tervalidasi','2026-12-23 01:18:56'),(9,6,7,3,NULL,'dasar','belum_siap','Mantap','2026-12-24','tervalidasi','2026-12-24 00:22:29'),(12,5,7,9,7,'ahli','belum_siap',NULL,'2026-12-25','tervalidasi','2026-12-24 23:26:51');
/*!40000 ALTER TABLE `log_aktivitas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_latihan_rumah`
--

DROP TABLE IF EXISTS `log_latihan_rumah`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_latihan_rumah` (
  `id_latihan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(10) unsigned NOT NULL,
  `id_user` int(10) unsigned NOT NULL,
  `id_langkah` int(10) unsigned NOT NULL,
  `path_file` varchar(255) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_latihan`),
  KEY `log_latihan_rumah_id_siswa_foreign` (`id_siswa`),
  KEY `log_latihan_rumah_id_user_foreign` (`id_user`),
  KEY `log_latihan_rumah_id_langkah_foreign` (`id_langkah`),
  CONSTRAINT `log_latihan_rumah_id_langkah_foreign` FOREIGN KEY (`id_langkah`) REFERENCES `langkah_modul` (`id_langkah`),
  CONSTRAINT `log_latihan_rumah_id_siswa_foreign` FOREIGN KEY (`id_siswa`) REFERENCES `siswa_abk` (`id_siswa`) ON DELETE CASCADE,
  CONSTRAINT `log_latihan_rumah_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_latihan_rumah`
--

LOCK TABLES `log_latihan_rumah` WRITE;
/*!40000 ALTER TABLE `log_latihan_rumah` DISABLE KEYS */;
INSERT INTO `log_latihan_rumah` VALUES (1,5,9,1,NULL,NULL,'2026-12-23 08:29:25'),(2,5,9,2,NULL,NULL,'2026-12-23 08:29:32');
/*!40000 ALTER TABLE `log_latihan_rumah` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_sistem`
--

DROP TABLE IF EXISTS `log_sistem`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `log_sistem` (
  `id_log_sistem` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_user` int(10) unsigned DEFAULT NULL,
  `tipe_aksi` varchar(100) NOT NULL,
  `level` enum('info','warning','error') NOT NULL DEFAULT 'info',
  `deskripsi` text NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_log_sistem`),
  KEY `log_sistem_id_user_foreign` (`id_user`),
  CONSTRAINT `log_sistem_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_sistem`
--

LOCK TABLES `log_sistem` WRITE;
/*!40000 ALTER TABLE `log_sistem` DISABLE KEYS */;
INSERT INTO `log_sistem` VALUES (1,4,'seed','info','Database InkluSkill di-seed','2026-12-23 04:15:15'),(2,5,'pengajuan_review','info','Pengajuan #2 (Sari Dewi) direview: diterima','2026-12-23 06:42:46'),(3,5,'penyaluran_ajukan','info','Pengajuan penyaluran Dapuy ke CV Bandung Konveksi menunggu persetujuan orang tua','2026-12-23 06:51:14'),(4,5,'keterampilan_update','info','Keterampilan #5 diperbarui oleh Dryhus Dzacky Damingtyas.S','2026-12-23 06:53:18'),(5,5,'keterampilan_update','info','Keterampilan #5 diperbarui oleh Dryhus Dzacky Damingtyas.S','2026-12-23 06:53:19'),(6,5,'keterampilan_update','info','Keterampilan #10 diperbarui oleh Dryhus Dzacky Damingtyas.S','2026-12-23 06:53:21'),(7,5,'keterampilan_update','info','Keterampilan #8 diperbarui oleh Dryhus Dzacky Damingtyas.S','2026-12-23 06:53:21'),(8,5,'pengajuan_review','info','Pengajuan #3 (Dapuy) direview: diterima','2026-12-23 06:55:41'),(9,5,'penyaluran_ajukan','info','Pengajuan penyaluran Dapuy ke CV Bandung Konveksi menunggu persetujuan orang tua','2026-12-23 06:56:02'),(10,5,'validasi_profil','info','Profil kompetensi Dapuy diverifikasi: tervalidasi','2026-12-23 06:57:45'),(11,5,'pengajuan_review','info','Pengajuan #4 (Dapuy) direview: diterima','2026-12-23 08:21:52'),(12,5,'penyaluran_ajukan','info','Pengajuan penyaluran Dapuy ke UD Roti Mama menunggu persetujuan orang tua','2026-12-23 08:23:44'),(13,5,'keterampilan_update','info','Keterampilan #5 diperbarui oleh Dryhus Dzacky Damingtyas.S','2026-12-23 08:27:11'),(14,5,'keterampilan_update','info','Keterampilan #8 diperbarui oleh Dryhus Dzacky Damingtyas.S','2026-12-23 08:27:12'),(15,5,'keterampilan_update','info','Keterampilan #10 diperbarui oleh Dryhus Dzacky Damingtyas.S','2026-12-23 08:27:13'),(16,5,'keterampilan_update','info','Keterampilan #5 diperbarui oleh Dryhus Dzacky Damingtyas.S','2026-12-25 06:09:40'),(17,5,'keterampilan_update','info','Keterampilan #5 diperbarui oleh Dryhus Dzacky Damingtyas.S','2026-12-25 06:09:43'),(18,4,'penyaluran_ajukan','info','Penyaluran Sari Dewi ke UD Roti Mama langsung diterapkan','2026-12-25 06:41:42'),(19,5,'penyaluran_ajukan','info','Penyaluran Dapuy ke CV Bandung Konveksi langsung diterapkan','2026-12-25 06:45:44'),(20,4,'sekolah_create','info','Sekolah baru \"SLB Uji 9570\" ditambahkan oleh Ahmad Fauzi','2026-12-25 07:01:27'),(21,4,'sekolah_update','info','Sekolah #4 diperbarui oleh Ahmad Fauzi','2026-12-25 07:01:28'),(22,4,'sekolah_delete','warning','Sekolah \"SLB Uji Edit 9570\" dihapus oleh Ahmad Fauzi','2026-12-25 07:01:29'),(23,5,'sekolah_create','info','Sekolah baru \"SLB 3 Bandung\" ditambahkan oleh Dryhus Dzacky Damingtyas.S','2026-12-25 07:05:43');
/*!40000 ALTER TABLE `log_sistem` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lowongan_mitra`
--

DROP TABLE IF EXISTS `lowongan_mitra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lowongan_mitra` (
  `id_lowongan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_mitra` int(10) unsigned NOT NULL,
  `id_keterampilan` int(10) unsigned DEFAULT NULL,
  `judul_posisi` varchar(150) NOT NULL,
  `jumlah_posisi` tinyint(4) NOT NULL DEFAULT 1,
  `deskripsi` text DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `status` enum('buka','tutup','selesai') NOT NULL DEFAULT 'buka',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_lowongan`),
  KEY `lowongan_mitra_id_mitra_foreign` (`id_mitra`),
  KEY `lowongan_mitra_id_keterampilan_foreign` (`id_keterampilan`),
  CONSTRAINT `lowongan_mitra_id_keterampilan_foreign` FOREIGN KEY (`id_keterampilan`) REFERENCES `keterampilan` (`id_keterampilan`) ON DELETE SET NULL,
  CONSTRAINT `lowongan_mitra_id_mitra_foreign` FOREIGN KEY (`id_mitra`) REFERENCES `mitra_industri` (`id_mitra`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lowongan_mitra`
--

LOCK TABLES `lowongan_mitra` WRITE;
/*!40000 ALTER TABLE `lowongan_mitra` DISABLE KEYS */;
INSERT INTO `lowongan_mitra` VALUES (1,1,1,'Asisten Penjahit',2,'Membantu proses penjahitan di konveksi','2027-01-23','tutup','2026-12-22 21:15:15'),(2,2,7,'Asisten Pembuat Kue',1,'Membantu produksi kue harian','2027-02-23','buka','2026-12-22 21:15:15'),(3,3,5,'Operator Laundry',2,'Mencuci dan menyetrika pakaian pelanggan','2027-01-13','buka','2026-12-22 21:15:15'),(4,1,5,'Staff',1,NULL,'2026-12-25','buka','2026-12-22 23:54:54'),(5,1,NULL,'Staff Asisten',5,NULL,'2026-12-25','buka','2026-12-23 01:24:38');
/*!40000 ALTER TABLE `lowongan_mitra` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `media_log`
--

DROP TABLE IF EXISTS `media_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `media_log` (
  `id_media` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_log` int(10) unsigned NOT NULL,
  `path_file` varchar(255) NOT NULL,
  `tipe_file` enum('foto','video') NOT NULL,
  `caption` text DEFAULT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_media`),
  KEY `media_log_id_log_foreign` (`id_log`),
  CONSTRAINT `media_log_id_log_foreign` FOREIGN KEY (`id_log`) REFERENCES `log_aktivitas` (`id_log`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `media_log`
--

LOCK TABLES `media_log` WRITE;
/*!40000 ALTER TABLE `media_log` DISABLE KEYS */;
INSERT INTO `media_log` VALUES (2,9,'http://localhost:8000/storage/media/875e8e95-af4a-471d-8818-431c4431a9da.png','foto',NULL,'2026-12-24 07:22:33'),(3,12,'http://localhost:8000/storage/media/0e46b05a-802b-4116-b5c2-2c90e281d5b3.png','foto',NULL,'2026-12-25 06:26:55');
/*!40000 ALTER TABLE `media_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_01_01_000001_create_inkluskill_core_tables',1),(5,'2026_01_01_000002_create_inkluskill_learning_tables',1),(6,'2026_01_01_000003_create_inkluskill_distribution_tables',1),(7,'2026_12_16_071449_create_personal_access_tokens_table',1),(8,'2026_12_23_000001_add_sequence_diagram_fields',1),(9,'2026_12_24_000001_create_modul_ortu_table',2),(10,'2026_12_25_000001_auto_validate_all_logs',3),(11,'2026_12_25_000002_add_id_modul_to_log_aktivitas',4),(12,'2026_12_25_000003_auto_approve_persetujuan_data',5);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mitra_industri`
--

DROP TABLE IF EXISTS `mitra_industri`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mitra_industri` (
  `id_mitra` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_perusahaan` varchar(150) NOT NULL,
  `bidang_usaha` varchar(100) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `kota_kabupaten` varchar(100) DEFAULT NULL,
  `kontak_pic` varchar(100) DEFAULT NULL,
  `nomor_telepon` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `id_pengelola` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_mitra`),
  KEY `mitra_industri_id_pengelola_foreign` (`id_pengelola`),
  CONSTRAINT `mitra_industri_id_pengelola_foreign` FOREIGN KEY (`id_pengelola`) REFERENCES `users` (`id_user`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mitra_industri`
--

LOCK TABLES `mitra_industri` WRITE;
/*!40000 ALTER TABLE `mitra_industri` DISABLE KEYS */;
INSERT INTO `mitra_industri` VALUES (1,'CV Bandung Konveksi','Konveksi Pakaian',NULL,'Bandung','Pak Hendra','08123456001',NULL,'aktif',4,'2026-12-22 21:15:15'),(2,'UD Roti Mama','Bakeri dan Kuliner',NULL,'Bandung','Bu Ratna','08123456002',NULL,'aktif',4,'2026-12-22 21:15:15'),(3,'Laundry Bersih Jaya','Laundry',NULL,'Bandung','Pak Dani','08123456003',NULL,'aktif',4,'2026-12-22 21:15:15');
/*!40000 ALTER TABLE `mitra_industri` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modul_ajar`
--

DROP TABLE IF EXISTS `modul_ajar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `modul_ajar` (
  `id_modul` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_keterampilan` int(10) unsigned NOT NULL,
  `judul_modul` varchar(200) NOT NULL,
  `tingkat_kesulitan` enum('dasar','menengah','lanjut') NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `relevansi_industri` varchar(255) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_modul`),
  KEY `modul_ajar_id_keterampilan_foreign` (`id_keterampilan`),
  CONSTRAINT `modul_ajar_id_keterampilan_foreign` FOREIGN KEY (`id_keterampilan`) REFERENCES `keterampilan` (`id_keterampilan`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modul_ajar`
--

LOCK TABLES `modul_ajar` WRITE;
/*!40000 ALTER TABLE `modul_ajar` DISABLE KEYS */;
INSERT INTO `modul_ajar` VALUES (1,1,'Pengenalan Mesin Jahit','dasar','Belajar bagian mesin jahit','Konveksi, Fashion','aktif','2026-12-22 21:15:15'),(2,1,'Pola Dasar Pakaian','menengah','Membuat pola baju sederhana','Konveksi, Boutique','aktif','2026-12-22 21:15:15'),(3,2,'Teknik Memasak Dasar','dasar','Alat masak dan teknik dasar','Katering, Restoran','aktif','2026-12-22 21:15:15'),(4,7,'Membuat Kue Kering','dasar','Aneka kue kering cemilan','Bakeri, Toko Kue','aktif','2026-12-22 21:15:15'),(5,3,'Sablon Manual Dasar','dasar','Sablon screen dan cat tekstil','Percetakan, Konveksi','aktif','2026-12-22 21:15:15'),(7,9,'Phyton 2.0','lanjut','miaw','Industri','aktif','2026-12-24 23:22:02');
/*!40000 ALTER TABLE `modul_ajar` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modul_ortu`
--

DROP TABLE IF EXISTS `modul_ortu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `modul_ortu` (
  `id_modul_ortu` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(10) unsigned NOT NULL,
  `id_guru` int(10) unsigned NOT NULL,
  `id_modul` int(10) unsigned DEFAULT NULL,
  `judul` varchar(200) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `tugas` text DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `status` enum('aktif','selesai','dibatalkan') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_modul_ortu`),
  KEY `modul_ortu_id_siswa_foreign` (`id_siswa`),
  KEY `modul_ortu_id_guru_foreign` (`id_guru`),
  KEY `modul_ortu_id_modul_foreign` (`id_modul`),
  CONSTRAINT `modul_ortu_id_guru_foreign` FOREIGN KEY (`id_guru`) REFERENCES `users` (`id_user`),
  CONSTRAINT `modul_ortu_id_modul_foreign` FOREIGN KEY (`id_modul`) REFERENCES `modul_ajar` (`id_modul`) ON DELETE SET NULL,
  CONSTRAINT `modul_ortu_id_siswa_foreign` FOREIGN KEY (`id_siswa`) REFERENCES `siswa_abk` (`id_siswa`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modul_ortu`
--

LOCK TABLES `modul_ortu` WRITE;
/*!40000 ALTER TABLE `modul_ortu` DISABLE KEYS */;
INSERT INTO `modul_ortu` VALUES (3,5,7,1,'Praktek Menjahit',NULL,'jangan lupa ini ya bu','2026-12-26','aktif','2026-12-24 01:17:00','2026-12-24 01:17:00');
/*!40000 ALTER TABLE `modul_ortu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifikasi`
--

DROP TABLE IF EXISTS `notifikasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifikasi` (
  `id_notif` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_user` int(10) unsigned NOT NULL,
  `tipe` varchar(50) NOT NULL,
  `judul` varchar(200) NOT NULL,
  `pesan` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `url_target` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_notif`),
  KEY `notifikasi_id_user_foreign` (`id_user`),
  CONSTRAINT `notifikasi_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifikasi`
--

LOCK TABLES `notifikasi` WRITE;
/*!40000 ALTER TABLE `notifikasi` DISABLE KEYS */;
INSERT INTO `notifikasi` VALUES (1,1,'pengajuan','Pengajuan Diterima','Pengajuan Farhan Maulana telah diterima dinas',0,'/guru/pengajuan','2026-12-22 04:15:16'),(2,4,'pengajuan_baru','Pengajuan Baru Masuk','Guru Dita mengajukan Sari Dewi untuk penyaluran',0,'/dinas/siswa','2026-12-22 23:15:16'),(3,3,'progress','Update Progress Farhan','Farhan berhasil meningkat ke level mahir menjahit',0,'/orangtua/feed','2026-12-23 02:15:16'),(4,1,'pengajuan_review','Pengajuan Diterima','Pengajuan Sari Dewi telah diterima oleh dinas',0,'/guru/pengajuan','2026-12-23 06:42:46'),(5,4,'pengajuan_baru','Pengajuan Siswa Baru','Dryhus Dzacky Damingtyas.S mengajukan Dapuy untuk penyaluran',0,'/dinas/pengajuan','2026-12-23 06:46:48'),(6,5,'pengajuan_baru','Pengajuan Siswa Baru','Dryhus Dzacky Damingtyas.S mengajukan Dapuy untuk penyaluran',0,'/dinas/pengajuan','2026-12-23 06:46:48'),(7,6,'pengajuan_baru','Pengajuan Siswa Baru','Dryhus Dzacky Damingtyas.S mengajukan Dapuy untuk penyaluran',0,'/dinas/pengajuan','2026-12-23 06:46:48'),(8,7,'pengajuan_review','Pengajuan Diterima','Pengajuan Dapuy telah diterima oleh dinas',0,'/guru/pengajuan','2026-12-23 06:55:41'),(9,7,'validasi_profil','Hasil Validasi Profil','Profil kompetensi Dapuy telah tervalidasi oleh dinas.',0,'/guru/siswa/5','2026-12-23 06:57:45'),(10,4,'pengajuan_baru','Pengajuan Siswa Baru','Dryhus Dzacky Damingtyas.S mengajukan Dapuy untuk penyaluran',0,'/dinas/pengajuan','2026-12-23 08:20:55'),(11,5,'pengajuan_baru','Pengajuan Siswa Baru','Dryhus Dzacky Damingtyas.S mengajukan Dapuy untuk penyaluran',0,'/dinas/pengajuan','2026-12-23 08:20:55'),(12,6,'pengajuan_baru','Pengajuan Siswa Baru','Dryhus Dzacky Damingtyas.S mengajukan Dapuy untuk penyaluran',0,'/dinas/pengajuan','2026-12-23 08:20:55'),(13,7,'pengajuan_review','Pengajuan Diterima','Pengajuan Dapuy telah diterima oleh dinas',0,'/guru/pengajuan','2026-12-23 08:21:52'),(14,9,'persetujuan_data','Permintaan Persetujuan Data','Dinas mengajukan penyaluran Dapuy ke UD Roti Mama. Mohon berikan persetujuan.',1,'/orangtua/persetujuan','2026-12-23 08:23:44'),(15,9,'pipeline_baru','Siswa Direkomendasikan','Dapuy telah direkomendasikan ke mitra industri',1,'/orangtua/feed','2026-12-23 08:25:16'),(17,9,'penyaluran_kerja','Pengajuan Kerja ABK','Anak Anda Dapuy sedang diajukan kerja ke CV Bandung Konveksi sebagai Operator Laundry.',0,'/orangtua/dashboard','2026-12-25 06:45:44');
/*!40000 ALTER TABLE `notifikasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengajuan_ke_dinas`
--

DROP TABLE IF EXISTS `pengajuan_ke_dinas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pengajuan_ke_dinas` (
  `id_pengajuan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(10) unsigned NOT NULL,
  `id_guru` int(10) unsigned NOT NULL,
  `keterangan` text DEFAULT NULL,
  `status` enum('diajukan','diterima','dikembalikan') NOT NULL DEFAULT 'diajukan',
  `catatan_dinas` text DEFAULT NULL,
  `id_reviewer` int(10) unsigned DEFAULT NULL,
  `tanggal_pengajuan` datetime NOT NULL DEFAULT current_timestamp(),
  `tanggal_review` datetime DEFAULT NULL,
  PRIMARY KEY (`id_pengajuan`),
  KEY `pengajuan_ke_dinas_id_siswa_foreign` (`id_siswa`),
  KEY `pengajuan_ke_dinas_id_guru_foreign` (`id_guru`),
  KEY `pengajuan_ke_dinas_id_reviewer_foreign` (`id_reviewer`),
  CONSTRAINT `pengajuan_ke_dinas_id_guru_foreign` FOREIGN KEY (`id_guru`) REFERENCES `users` (`id_user`),
  CONSTRAINT `pengajuan_ke_dinas_id_reviewer_foreign` FOREIGN KEY (`id_reviewer`) REFERENCES `users` (`id_user`) ON DELETE SET NULL,
  CONSTRAINT `pengajuan_ke_dinas_id_siswa_foreign` FOREIGN KEY (`id_siswa`) REFERENCES `siswa_abk` (`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengajuan_ke_dinas`
--

LOCK TABLES `pengajuan_ke_dinas` WRITE;
/*!40000 ALTER TABLE `pengajuan_ke_dinas` DISABLE KEYS */;
INSERT INTO `pengajuan_ke_dinas` VALUES (1,1,1,'Farhan sudah menguasai menjahit level mahir, siap disalurkan','diterima',NULL,NULL,'2026-12-16 04:15:16','2026-12-17 04:15:16'),(2,2,1,'Sari menguasai pembuatan kue dasar, rekomendasi ke bakeri','diterima',NULL,5,'2026-12-21 04:15:16','2026-12-23 06:42:46'),(3,5,7,'Mantap ni pak','diterima',NULL,5,'2026-12-23 06:46:48','2026-12-23 06:55:41'),(4,5,7,'Udah oke ni pak','diterima',NULL,5,'2026-12-23 08:20:55','2026-12-23 08:21:52');
/*!40000 ALTER TABLE `pengajuan_ke_dinas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `persetujuan_data`
--

DROP TABLE IF EXISTS `persetujuan_data`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `persetujuan_data` (
  `id_persetujuan` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(10) unsigned NOT NULL,
  `id_mitra` int(10) unsigned NOT NULL,
  `id_lowongan` int(10) unsigned DEFAULT NULL,
  `id_pengajuan` int(10) unsigned DEFAULT NULL,
  `id_pengaju` int(10) unsigned NOT NULL,
  `status` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `catatan` text DEFAULT NULL,
  `tanggal_pengajuan` datetime NOT NULL DEFAULT current_timestamp(),
  `tanggal_keputusan` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_persetujuan`),
  KEY `persetujuan_data_id_siswa_foreign` (`id_siswa`),
  KEY `persetujuan_data_id_mitra_foreign` (`id_mitra`),
  KEY `persetujuan_data_id_lowongan_foreign` (`id_lowongan`),
  KEY `persetujuan_data_id_pengajuan_foreign` (`id_pengajuan`),
  KEY `persetujuan_data_id_pengaju_foreign` (`id_pengaju`),
  CONSTRAINT `persetujuan_data_id_lowongan_foreign` FOREIGN KEY (`id_lowongan`) REFERENCES `lowongan_mitra` (`id_lowongan`) ON DELETE SET NULL,
  CONSTRAINT `persetujuan_data_id_mitra_foreign` FOREIGN KEY (`id_mitra`) REFERENCES `mitra_industri` (`id_mitra`) ON DELETE CASCADE,
  CONSTRAINT `persetujuan_data_id_pengaju_foreign` FOREIGN KEY (`id_pengaju`) REFERENCES `users` (`id_user`),
  CONSTRAINT `persetujuan_data_id_pengajuan_foreign` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan_ke_dinas` (`id_pengajuan`) ON DELETE SET NULL,
  CONSTRAINT `persetujuan_data_id_siswa_foreign` FOREIGN KEY (`id_siswa`) REFERENCES `siswa_abk` (`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `persetujuan_data`
--

LOCK TABLES `persetujuan_data` WRITE;
/*!40000 ALTER TABLE `persetujuan_data` DISABLE KEYS */;
INSERT INTO `persetujuan_data` VALUES (1,1,1,1,1,4,'disetujui','Disetujui orang tua','2026-12-15 04:15:16','2026-12-16 04:15:16','2026-12-14 21:15:16','2026-12-15 21:15:16'),(2,2,2,2,2,4,'disetujui','Menunggu persetujuan orang tua','2026-12-22 04:15:16','2026-12-25 06:41:21','2026-12-21 21:15:16','2026-12-24 23:41:21'),(3,5,1,2,NULL,5,'disetujui',NULL,'2026-12-23 06:51:14','2026-12-25 06:41:21','2026-12-22 23:51:14','2026-12-24 23:41:21'),(4,5,1,4,NULL,5,'disetujui',NULL,'2026-12-23 06:56:02','2026-12-25 06:41:21','2026-12-22 23:56:02','2026-12-24 23:41:21'),(5,5,2,2,NULL,5,'disetujui',NULL,'2026-12-23 08:23:44','2026-12-25 06:41:21','2026-12-23 01:23:44','2026-12-24 23:41:21'),(7,5,1,3,4,5,'disetujui',NULL,'2026-12-25 06:45:44','2026-12-25 06:45:44','2026-12-24 23:45:44','2026-12-24 23:45:44');
/*!40000 ALTER TABLE `persetujuan_data` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
INSERT INTO `personal_access_tokens` VALUES (1,'Modules\\Core\\Models\\User',1,'api-token','fe937f1a10202940fc44a12c512aa6961ecf4e9d2d15f4124d308d3e222acb58','[\"*\"]','2026-12-22 21:15:23',NULL,'2026-12-22 21:15:22','2026-12-22 21:15:23'),(2,'Modules\\Core\\Models\\User',3,'api-token','65fb9889c31ef714fc952699e7606b413ee172ba071140c037d85ad1353ef307','[\"*\"]','2026-12-22 21:15:24',NULL,'2026-12-22 21:15:23','2026-12-22 21:15:24'),(3,'Modules\\Core\\Models\\User',4,'api-token','04147fa2e648fa5ad07ea6359b687a56b246537b8f3fdd01e70665da5a6c34e4','[\"*\"]','2026-12-22 21:15:25',NULL,'2026-12-22 21:15:23','2026-12-22 21:15:25'),(4,'Modules\\Core\\Models\\User',5,'api-token','69861a5a0306407fece7cea85288088dceaef6cccc1b16863e9d0aa88628e364','[\"*\"]','2026-12-22 21:20:15',NULL,'2026-12-22 21:19:42','2026-12-22 21:20:15'),(5,'Modules\\Core\\Models\\User',6,'api-token','828353e5d535a3a76b00666a61d1f78f9b3135c250bf3f2eb661dd774e0cf2d5','[\"*\"]','2026-12-22 21:21:01',NULL,'2026-12-22 21:20:48','2026-12-22 21:21:01'),(6,'Modules\\Core\\Models\\User',7,'api-token','517ecd71a9843425bdb673ad614e98b7394f7927a848ca40c4046cc23612b017','[\"*\"]','2026-12-22 21:22:01',NULL,'2026-12-22 21:21:49','2026-12-22 21:22:01'),(7,'Modules\\Core\\Models\\User',8,'api-token','ad69657f766a2a7f5b83c34ada4c8adfbc8f6d8468b3f2e2a0b5225ffc475e56','[\"*\"]','2026-12-22 21:23:23',NULL,'2026-12-22 21:23:17','2026-12-22 21:23:23'),(8,'Modules\\Core\\Models\\User',5,'api-token','78b3f787113302ebac4d58298bfae41507571bdc4d5bb678d1bcf3a6a64bd184','[\"*\"]','2026-12-22 23:43:37',NULL,'2026-12-22 23:42:30','2026-12-22 23:43:37'),(9,'Modules\\Core\\Models\\User',8,'api-token','d1cef141eb2b817512fec8d21be470b9cbfd523de9beaf5653d4f3d4791baa54','[\"*\"]','2026-12-22 23:43:55',NULL,'2026-12-22 23:43:43','2026-12-22 23:43:55'),(10,'Modules\\Core\\Models\\User',7,'api-token','3145747916526ced89b4608c5bc3024f9531b7407d12c3408bb1287f92c966e0','[\"*\"]','2026-12-22 23:49:08',NULL,'2026-12-22 23:44:04','2026-12-22 23:49:08'),(11,'Modules\\Core\\Models\\User',5,'api-token','0a36543feb87ed711a3b4bee947d01a3c673d9294b97277c70af41033f072676','[\"*\"]','2026-12-23 00:06:11',NULL,'2026-12-22 23:49:21','2026-12-23 00:06:11'),(12,'Modules\\Core\\Models\\User',8,'api-token','cbfe763785bd76cdb8658241ac6fd5782612b76389acd83b21a5945ff6f08193','[\"*\"]','2026-12-23 00:06:38',NULL,'2026-12-23 00:06:30','2026-12-23 00:06:38'),(13,'Modules\\Core\\Models\\User',9,'api-token','3860cff2a0528f93ecff7fe71235315dc3cd7872a75aa45250ea932c149d4c09','[\"*\"]','2026-12-23 00:08:43',NULL,'2026-12-23 00:07:46','2026-12-23 00:08:43'),(14,'Modules\\Core\\Models\\User',7,'api-token','9884c136e74879357cf70f9c9134e38f640f90720395ef458b14ba71fb302ff2','[\"*\"]','2026-12-23 00:10:50',NULL,'2026-12-23 00:09:02','2026-12-23 00:10:50'),(15,'Modules\\Core\\Models\\User',5,'api-token','551ebed684e5917e09f66b96db01672a1ac17036be901738dd72c2b9a75458d6','[\"*\"]','2026-12-23 00:12:54',NULL,'2026-12-23 00:11:31','2026-12-23 00:12:54'),(16,'Modules\\Core\\Models\\User',7,'api-token','d7fedb7efd75e40e16b6436558601e010ae673e208910456a9aee868f86add22','[\"*\"]','2026-12-23 01:20:56',NULL,'2026-12-23 01:16:52','2026-12-23 01:20:56'),(17,'Modules\\Core\\Models\\User',5,'api-token','a97b88e82db186b31bd27768002fadc4ff6f5d042c9623e9cd99bc38de1e78ae','[\"*\"]','2026-12-23 01:27:16',NULL,'2026-12-23 01:21:19','2026-12-23 01:27:16'),(18,'Modules\\Core\\Models\\User',9,'api-token','ef0818ad397cf4518c4daad978d66bda9b1748c887c8f73fbfa2ef39a0de3264','[\"*\"]','2026-12-23 01:29:34',NULL,'2026-12-23 01:27:43','2026-12-23 01:29:34'),(19,'Modules\\Core\\Models\\User',1,'api-token','74e735d04ad65c4c909d881aa7afba0ed62c4fd38b3e28ad4ba1035ec4db4293','[\"*\"]',NULL,NULL,'2026-12-24 00:01:58','2026-12-24 00:01:58'),(20,'Modules\\Core\\Models\\User',10,'api-token','d3e4045da8614108dea62e9dd7272a625a31843dd4633ba42f8a7fcfdd42a407','[\"*\"]',NULL,NULL,'2026-12-24 00:02:16','2026-12-24 00:02:16'),(21,'Modules\\Core\\Models\\User',5,'api-token','21fca280b282beaf2c6a765bf6d90e04efd25c4932c2a42abe084e2f76a0204c','[\"*\"]','2026-12-24 00:04:25',NULL,'2026-12-24 00:04:12','2026-12-24 00:04:25'),(22,'Modules\\Core\\Models\\User',5,'api-token','2303a1c7745fa03c9583b3641f48395d5ce11470e14652f0eef1cd6b54d627cf','[\"*\"]','2026-12-24 00:11:24',NULL,'2026-12-24 00:08:57','2026-12-24 00:11:24'),(23,'Modules\\Core\\Models\\User',7,'api-token','5b0a89c009ffd7951cdbc1c79cea2c4b7895104744e093caa3d42b5eec3a72ed','[\"*\"]','2026-12-24 00:31:40',NULL,'2026-12-24 00:11:37','2026-12-24 00:31:40'),(24,'Modules\\Core\\Models\\User',1,'api-token','cbd4147a78de328226c254bed491721e97ce43d37832a0312e3bdb14f2ec5869','[\"*\"]','2026-12-24 00:18:47',NULL,'2026-12-24 00:18:43','2026-12-24 00:18:47'),(25,'Modules\\Core\\Models\\User',1,'api-token','e65b4fcfcfed7cff778e7c12618de3e87df68a074a24f88e7458dcea60276630','[\"*\"]','2026-12-24 00:42:09',NULL,'2026-12-24 00:18:54','2026-12-24 00:42:09'),(26,'Modules\\Core\\Models\\User',9,'api-token','692f9346791033abf07b8dbac975ef60e453354f9f3b70d9087f6c4759c6f280','[\"*\"]','2026-12-24 00:35:14',NULL,'2026-12-24 00:33:01','2026-12-24 00:35:14'),(27,'Modules\\Core\\Models\\User',7,'api-token','cd8dfaf2f2b42406b572235e13307711c4d8f3d5c9cee7e0e756844c733c7d31','[\"*\"]','2026-12-24 01:17:01',NULL,'2026-12-24 00:35:45','2026-12-24 01:17:01'),(28,'Modules\\Core\\Models\\User',1,'api-token','fb42d383dfba2a266060c3ed745300a82d1809cd3d3f80d1a4c82ffbe03df454','[\"*\"]','2026-12-24 00:41:34',NULL,'2026-12-24 00:41:25','2026-12-24 00:41:34'),(29,'Modules\\Core\\Models\\User',3,'api-token','1a4b1a5395808544b786e30ac76f6352cab24851559837730b72ae7c12543462','[\"*\"]','2026-12-24 00:41:32',NULL,'2026-12-24 00:41:26','2026-12-24 00:41:32'),(30,'Modules\\Core\\Models\\User',1,'api-token','8fc772de865153b9797f4fe30bedf235fa9989f6484ac531d00e7edb700703a0','[\"*\"]','2026-12-24 00:41:42',NULL,'2026-12-24 00:41:42','2026-12-24 00:41:42'),(31,'Modules\\Core\\Models\\User',3,'api-token','1409f186409d8ef6ea14d6149fc5c4d4aefda958a4077fbc16e0e80117c14326','[\"*\"]','2026-12-24 23:25:38',NULL,'2026-12-24 00:42:11','2026-12-24 23:25:38'),(32,'Modules\\Core\\Models\\User',9,'api-token','dd6ece2055b5032d91c22ec76e36a7287e0f426135f724c146d3ef3d096bb193','[\"*\"]','2026-12-24 01:18:12',NULL,'2026-12-24 01:17:19','2026-12-24 01:18:12'),(33,'Modules\\Core\\Models\\User',5,'api-token','bc20d9b1a30f0d7a61003cc5a91206e492fb71fbecdf13f061bc0e0af779ea8b','[\"*\"]','2026-12-24 22:40:16',NULL,'2026-12-24 22:40:09','2026-12-24 22:40:16'),(34,'Modules\\Core\\Models\\User',7,'api-token','8061764b687d62bec0737c438a28089eccc71c89dc1107941dd880a1f87ef1cb','[\"*\"]','2026-12-24 22:46:23',NULL,'2026-12-24 22:40:37','2026-12-24 22:46:23'),(35,'Modules\\Core\\Models\\User',9,'api-token','4a3e15df9ea07c7a26859b33cb7448f0d6e47abc2790b0ac1fc20de0cd0bd9be','[\"*\"]','2026-12-24 22:55:10',NULL,'2026-12-24 22:46:39','2026-12-24 22:55:10'),(36,'Modules\\Core\\Models\\User',5,'api-token','329dea4bf2fbe5d03e359015686262396253854078e40b7d5d029472b198a81e','[\"*\"]','2026-12-24 22:56:37',NULL,'2026-12-24 22:56:31','2026-12-24 22:56:37'),(37,'Modules\\Core\\Models\\User',5,'api-token','05d9d0c126fddcf299d30b55d06edfe55fec553b83ddc1b338d03a4fe639cada','[\"*\"]','2026-12-24 22:58:44',NULL,'2026-12-24 22:58:06','2026-12-24 22:58:44'),(38,'Modules\\Core\\Models\\User',5,'api-token','f6da4789f3b0bb4bb99e146845e5c431f95da7d6a09498db88a4aa52da32fd35','[\"*\"]','2026-12-24 23:09:44',NULL,'2026-12-24 23:01:51','2026-12-24 23:09:44'),(39,'Modules\\Core\\Models\\User',7,'api-token','37e8395dc83abcbd0cd3df6992ee79c3114700d392a9421b798f0eca16f3df93','[\"*\"]','2026-12-24 23:27:25',NULL,'2026-12-24 23:17:07','2026-12-24 23:27:25'),(40,'Modules\\Core\\Models\\User',1,'api-token','2331b93af936104a0cf9c47932d55ca09b42576a96eb2657357397b291f80f19','[\"*\"]','2026-12-24 23:19:36',NULL,'2026-12-24 23:19:33','2026-12-24 23:19:36'),(41,'Modules\\Core\\Models\\User',1,'api-token','5d664b66005ec81ab50d922bc7654661381aa4a7f97fddeca004ad5abf79de3a','[\"*\"]','2026-12-24 23:25:13',NULL,'2026-12-24 23:25:11','2026-12-24 23:25:13'),(42,'Modules\\Core\\Models\\User',1,'api-token','1723165fb2e17ca0bcba4f87e1a1c529aba41fbc12ebae0335eccd6b20c73bc5','[\"*\"]','2026-12-24 23:31:28',NULL,'2026-12-24 23:25:39','2026-12-24 23:31:28'),(43,'Modules\\Core\\Models\\User',9,'api-token','507bb2eee0697b4eec660a51ad895581a0c213bfb458fe561f5f4e5e30b57143','[\"*\"]','2026-12-24 23:38:33',NULL,'2026-12-24 23:27:53','2026-12-24 23:38:33'),(44,'Modules\\Core\\Models\\User',3,'api-token','509048c0044bccf21a42d4e9cd53a5b717d4cb5b2c649d657c68efa27c91da76','[\"*\"]','2026-12-24 23:31:22',NULL,'2026-12-24 23:31:21','2026-12-24 23:31:22'),(45,'Modules\\Core\\Models\\User',3,'api-token','ccf72959c0f41099e6be75d77fc365d626e34c164e1a4200f31fa4d3c8b79834','[\"*\"]','2026-12-24 23:35:57',NULL,'2026-12-24 23:31:26','2026-12-24 23:35:57'),(46,'Modules\\Core\\Models\\User',3,'api-token','2f6ef3000d7eefdf5c93b94a418f98cfe17b8c248e248f478beea2112adc2415','[\"*\"]','2026-12-24 23:41:52',NULL,'2026-12-24 23:35:57','2026-12-24 23:41:52'),(47,'Modules\\Core\\Models\\User',5,'api-token','49f850014cbeb6ff5b56a23fd136a3c91d72577b184769d871f031c545084dc9','[\"*\"]','2026-12-24 23:41:33',NULL,'2026-12-24 23:38:47','2026-12-24 23:41:33'),(48,'Modules\\Core\\Models\\User',4,'api-token','af8b2b997152e1e84d709266b775fce6ea9017c6cf49c0e26328bb098b3c0ca1','[\"*\"]','2026-12-24 23:41:42',NULL,'2026-12-24 23:41:39','2026-12-24 23:41:42'),(49,'Modules\\Core\\Models\\User',3,'api-token','3c43627d9c9244d958e0e9513fa8338ad30fbe604d73ed353c0be1fe831b5987','[\"*\"]','2026-12-24 23:41:42',NULL,'2026-12-24 23:41:40','2026-12-24 23:41:42'),(50,'Modules\\Core\\Models\\User',3,'api-token','3a534957217dfee3992d1e98066f4614416cf06216d9749b057fe14b65ad1517','[\"*\"]','2026-12-24 23:52:02',NULL,'2026-12-24 23:41:50','2026-12-24 23:52:02'),(51,'Modules\\Core\\Models\\User',9,'api-token','23d3f8ff140d9524b169ff2fcc6fd319284dfca86c58288b725320a5088e9fef','[\"*\"]','2026-12-24 23:44:32',NULL,'2026-12-24 23:44:05','2026-12-24 23:44:32'),(52,'Modules\\Core\\Models\\User',5,'api-token','4d0cdfd8bbe26793a66d77e8b108604d058f14a1af80af86fc03bb8e4c4f2a77','[\"*\"]','2026-12-25 00:02:59',NULL,'2026-12-24 23:44:44','2026-12-25 00:02:59'),(53,'Modules\\Core\\Models\\User',9,'api-token','a74de1125612c30116a72c8235431fda78be7081a2a7740a8b78869eda9f120b','[\"*\"]','2026-12-24 23:49:17',NULL,'2026-12-24 23:45:02','2026-12-24 23:49:17'),(54,'Modules\\Core\\Models\\User',4,'api-token','c3b5c40b6388578cfeaab09d7552a189e09e54169316ba2e70ff86d60ff0c26e','[\"*\"]','2026-12-24 23:51:58',NULL,'2026-12-24 23:51:55','2026-12-24 23:51:58'),(55,'Modules\\Core\\Models\\User',4,'api-token','6a2c05eb61bcffd13c4f025ebfc49b63ec2eaab063938c45f618b95678fa4ca2','[\"*\"]','2026-12-24 23:56:19',NULL,'2026-12-24 23:52:01','2026-12-24 23:56:19'),(56,'Modules\\Core\\Models\\User',4,'api-token','c9e2b81b85a19b67c537b093d88f7c4dd0009b81df3a120789204030eb3bbe04','[\"*\"]','2026-12-25 00:01:35',NULL,'2026-12-24 23:56:17','2026-12-25 00:01:35'),(57,'Modules\\Core\\Models\\User',4,'api-token','314ba9bea615d88a94b268afc2589b610d552e09023fc6831684b00a3daf46f3','[\"*\"]','2026-12-25 00:01:29',NULL,'2026-12-25 00:01:26','2026-12-25 00:01:29'),(58,'Modules\\Core\\Models\\User',4,'api-token','93faa9ef419829e68abaf88da87d9f8c88c56b85b19ca3188338a69053319cd7','[\"*\"]','2026-12-25 00:09:04',NULL,'2026-12-25 00:01:33','2026-12-25 00:09:04'),(59,'Modules\\Core\\Models\\User',5,'api-token','6dffc59d58f784475d7daabfb2443f9eb0665d1348f8b3f24a1e8a95496cf471','[\"*\"]','2026-12-25 00:05:43',NULL,'2026-12-25 00:04:49','2026-12-25 00:05:43'),(60,'Modules\\Core\\Models\\User',5,'api-token','dabe92f7f8287cd9b86523a6cf5bc6273b3eb0649b9a1b843db6c572b49a104d','[\"*\"]','2026-12-25 00:13:51',NULL,'2026-12-25 00:06:31','2026-12-25 00:13:51'),(61,'Modules\\Core\\Models\\User',4,'api-token','75b3540aae98922dc1c48ace17081a6cc0aa8de42c5f7a0d6e4adca2a7b805dc','[\"*\"]','2026-12-25 00:07:52',NULL,'2026-12-25 00:07:52','2026-12-25 00:07:52'),(62,'Modules\\Core\\Models\\User',4,'api-token','c5eaa76505997def14666e3f988f8a71d2e3ceeeceb5f13849ea596bf0ad7702','[\"*\"]','2026-12-25 00:08:58',NULL,'2026-12-25 00:08:57','2026-12-25 00:08:58'),(63,'Modules\\Core\\Models\\User',4,'api-token','bf3f2301273a7941cea8026b836ad9f8e0d311ef72082cd2c2d6a7a98cbe4d91','[\"*\"]','2026-12-25 00:09:12',NULL,'2026-12-25 00:09:02','2026-12-25 00:09:12');
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pipeline_penyaluran`
--

DROP TABLE IF EXISTS `pipeline_penyaluran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pipeline_penyaluran` (
  `id_pipeline` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_pengajuan` int(10) unsigned NOT NULL,
  `id_siswa` int(10) unsigned NOT NULL,
  `id_lowongan` int(10) unsigned DEFAULT NULL,
  `persentase_match` decimal(5,2) DEFAULT NULL,
  `status_tahap` enum('direkomendasikan','wawancara','penawaran','diterima','ditolak') NOT NULL DEFAULT 'direkomendasikan',
  `catatan` text DEFAULT NULL,
  `id_update_oleh` int(10) unsigned NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_pipeline`),
  UNIQUE KEY `uq_siswa_lowongan` (`id_siswa`,`id_lowongan`),
  KEY `pipeline_penyaluran_id_pengajuan_foreign` (`id_pengajuan`),
  KEY `pipeline_penyaluran_id_lowongan_foreign` (`id_lowongan`),
  KEY `pipeline_penyaluran_id_update_oleh_foreign` (`id_update_oleh`),
  CONSTRAINT `pipeline_penyaluran_id_lowongan_foreign` FOREIGN KEY (`id_lowongan`) REFERENCES `lowongan_mitra` (`id_lowongan`) ON DELETE SET NULL,
  CONSTRAINT `pipeline_penyaluran_id_pengajuan_foreign` FOREIGN KEY (`id_pengajuan`) REFERENCES `pengajuan_ke_dinas` (`id_pengajuan`),
  CONSTRAINT `pipeline_penyaluran_id_siswa_foreign` FOREIGN KEY (`id_siswa`) REFERENCES `siswa_abk` (`id_siswa`),
  CONSTRAINT `pipeline_penyaluran_id_update_oleh_foreign` FOREIGN KEY (`id_update_oleh`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pipeline_penyaluran`
--

LOCK TABLES `pipeline_penyaluran` WRITE;
/*!40000 ALTER TABLE `pipeline_penyaluran` DISABLE KEYS */;
INSERT INTO `pipeline_penyaluran` VALUES (1,1,1,1,100.00,'diterima',NULL,5,'2026-12-22 23:56:50'),(2,3,5,4,100.00,'diterima',NULL,5,'2026-12-22 23:56:40'),(3,4,5,5,50.00,'penawaran',NULL,5,'2026-12-23 01:25:55'),(5,4,5,3,100.00,'direkomendasikan',NULL,5,'2026-12-24 23:45:44');
/*!40000 ALTER TABLE `pipeline_penyaluran` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_pelatihan`
--

DROP TABLE IF EXISTS `program_pelatihan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_pelatihan` (
  `id_program` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_program` varchar(150) NOT NULL,
  `id_keterampilan` int(10) unsigned DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `target_peserta` int(11) DEFAULT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `status` enum('aktif','selesai','dibatalkan') NOT NULL DEFAULT 'aktif',
  `id_pengelola` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_program`),
  KEY `program_pelatihan_id_keterampilan_foreign` (`id_keterampilan`),
  KEY `program_pelatihan_id_pengelola_foreign` (`id_pengelola`),
  CONSTRAINT `program_pelatihan_id_keterampilan_foreign` FOREIGN KEY (`id_keterampilan`) REFERENCES `keterampilan` (`id_keterampilan`) ON DELETE SET NULL,
  CONSTRAINT `program_pelatihan_id_pengelola_foreign` FOREIGN KEY (`id_pengelola`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_pelatihan`
--

LOCK TABLES `program_pelatihan` WRITE;
/*!40000 ALTER TABLE `program_pelatihan` DISABLE KEYS */;
INSERT INTO `program_pelatihan` VALUES (1,'Pelatihan Menjahit Dasar',1,'Program menjahit untuk ABK tunarungu',10,'2026-11-23','2027-02-23','aktif',4,'2026-12-22 21:15:15'),(2,'Kelas Tata Boga',2,'Memasak untuk ABK tunagrahita ringan',8,'2026-12-23','2027-03-23','aktif',4,'2026-12-22 21:15:15');
/*!40000 ALTER TABLE `program_pelatihan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sekolah`
--

DROP TABLE IF EXISTS `sekolah`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sekolah` (
  `id_sekolah` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_sekolah` varchar(150) NOT NULL,
  `alamat` text DEFAULT NULL,
  `kota_kabupaten` varchar(100) NOT NULL,
  `provinsi` varchar(100) DEFAULT NULL,
  `nomor_telepon` varchar(20) DEFAULT NULL,
  `email_sekolah` varchar(150) DEFAULT NULL,
  `status_verifikasi` enum('pending','terverifikasi','ditolak') NOT NULL DEFAULT 'pending',
  `id_verifikator` int(10) unsigned DEFAULT NULL,
  `catatan_verifikasi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_sekolah`),
  KEY `fk_sekolah_verifikator` (`id_verifikator`),
  CONSTRAINT `fk_sekolah_verifikator` FOREIGN KEY (`id_verifikator`) REFERENCES `users` (`id_user`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sekolah`
--

LOCK TABLES `sekolah` WRITE;
/*!40000 ALTER TABLE `sekolah` DISABLE KEYS */;
INSERT INTO `sekolah` VALUES (1,'SLB Negeri 1 Bandung','Jl. Pajajaran No. 52','Bandung','Jawa Barat',NULL,NULL,'terverifikasi',NULL,NULL,'2026-12-22 21:15:15'),(2,'SLB Widya Bhakti','Jl. Gatot Subroto No. 10','Bandung','Jawa Barat',NULL,NULL,'terverifikasi',NULL,NULL,'2026-12-22 21:15:15'),(3,'SLB Negeri Cileunyi','Jl. Cileunyi Raya No. 5','Bandung','Jawa Barat',NULL,NULL,'terverifikasi',NULL,NULL,'2026-12-22 21:15:15'),(5,'SLB 3 Bandung','Jl. Lombok, Bandung','Kota Bandung','Jawa Barat','0895605352141','dryhussmurf21@gmail.com','terverifikasi',NULL,NULL,'2026-12-25 00:05:43');
/*!40000 ALTER TABLE `sekolah` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('bVvah1rGsrIBJoSUvYL1hx10JnqQm9vAj9P8J1uJ',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.1 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoiSkhaTE00WmdTN2NhVzlLdWlvUlNMUHFiU2dTN0RSSXhVQ1lVMTdhNiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7Tjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1798010253);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `siswa_abk`
--

DROP TABLE IF EXISTS `siswa_abk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `siswa_abk` (
  `id_siswa` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `id_sekolah` int(10) unsigned NOT NULL,
  `kelas` varchar(50) DEFAULT NULL,
  `kategori_disabilitas` varchar(100) DEFAULT NULL,
  `tahun_masuk` year(4) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('aktif','lulus','nonaktif') NOT NULL DEFAULT 'aktif',
  `status_verifikasi_kompetensi` enum('menunggu','tervalidasi','perlu_revisi') NOT NULL DEFAULT 'menunggu',
  `catatan_verifikasi_kompetensi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_siswa`),
  KEY `siswa_abk_id_sekolah_foreign` (`id_sekolah`),
  CONSTRAINT `siswa_abk_id_sekolah_foreign` FOREIGN KEY (`id_sekolah`) REFERENCES `sekolah` (`id_sekolah`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `siswa_abk`
--

LOCK TABLES `siswa_abk` WRITE;
/*!40000 ALTER TABLE `siswa_abk` DISABLE KEYS */;
INSERT INTO `siswa_abk` VALUES (1,'Farhan Maulana','2005-03-15','L',1,'Kelas X','Tunarungu',2021,NULL,'aktif','tervalidasi',NULL,'2026-12-22 21:15:15'),(2,'Sari Dewi','2006-07-22','P',1,'Kelas X','Tunagrahita Ringan',2022,NULL,'aktif','menunggu',NULL,'2026-12-22 21:15:15'),(3,'Rizky Pratama','2004-11-10','L',1,'Kelas XI','Tunarungu',2020,NULL,'aktif','tervalidasi',NULL,'2026-12-22 21:15:15'),(4,'Ayu Lestari','2005-05-30','P',2,'Kelas XI','Tunagrahita Sedang',2021,NULL,'aktif','menunggu',NULL,'2026-12-22 21:15:15'),(5,'Dapuy','2026-12-24','L',1,'BD4SC-50-REG-03','Tunagrahita',2026,NULL,'aktif','tervalidasi',NULL,'2026-12-22 23:44:46'),(6,'Dapuy 2.0','2026-12-18','P',1,'X-Y','Down Syndrome',2026,NULL,'aktif','menunggu',NULL,'2026-12-24 00:21:34');
/*!40000 ALTER TABLE `siswa_abk` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `siswa_orang_tua`
--

DROP TABLE IF EXISTS `siswa_orang_tua`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `siswa_orang_tua` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(10) unsigned NOT NULL,
  `id_user` int(10) unsigned NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_siswa_user` (`id_siswa`,`id_user`),
  KEY `siswa_orang_tua_id_user_foreign` (`id_user`),
  CONSTRAINT `siswa_orang_tua_id_siswa_foreign` FOREIGN KEY (`id_siswa`) REFERENCES `siswa_abk` (`id_siswa`) ON DELETE CASCADE,
  CONSTRAINT `siswa_orang_tua_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `siswa_orang_tua`
--

LOCK TABLES `siswa_orang_tua` WRITE;
/*!40000 ALTER TABLE `siswa_orang_tua` DISABLE KEYS */;
INSERT INTO `siswa_orang_tua` VALUES (1,1,3,1),(2,2,3,0),(3,5,9,1);
/*!40000 ALTER TABLE `siswa_orang_tua` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id_user` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('guru','orang_tua','dinas') NOT NULL,
  `status` enum('pending','aktif','suspend') NOT NULL DEFAULT 'pending',
  `nomor_hp` varchar(20) DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT NULL,
  `id_sekolah` int(10) unsigned DEFAULT NULL,
  `kelas_ajar` varchar(50) DEFAULT NULL,
  `hubungan_abk` enum('orang_tua','wali','saudara') DEFAULT NULL,
  `preferensi_notif` enum('harian','mingguan','bulanan') DEFAULT 'mingguan',
  `channel_notif` varchar(50) DEFAULT 'app',
  `mode_tampilan` enum('detail','sederhana') DEFAULT 'detail',
  `nip` varchar(20) DEFAULT NULL,
  `unit_kerja` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uq_email` (`email`),
  KEY `fk_users_sekolah` (`id_sekolah`),
  CONSTRAINT `fk_users_sekolah` FOREIGN KEY (`id_sekolah`) REFERENCES `sekolah` (`id_sekolah`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Dita Rahayu','guru@inkluskill.id','$2y$12$3LAeB3SEKT7TDCeROKpKYuHTRfeJc77AWuWp7AY2xOK.49/hdQrpO','guru','aktif',NULL,NULL,1,'Kelas X',NULL,'mingguan','app','detail',NULL,NULL,'2026-12-22 21:15:15','2026-12-22 21:15:15'),(2,'Budi Santoso','guru2@inkluskill.id','$2y$12$3LAeB3SEKT7TDCeROKpKYuHTRfeJc77AWuWp7AY2xOK.49/hdQrpO','guru','aktif',NULL,NULL,1,'Kelas XI',NULL,'mingguan','app','detail',NULL,NULL,'2026-12-22 21:15:15','2026-12-22 21:15:15'),(3,'Siti Aminah','ortu@inkluskill.id','$2y$12$3LAeB3SEKT7TDCeROKpKYuHTRfeJc77AWuWp7AY2xOK.49/hdQrpO','orang_tua','aktif',NULL,NULL,NULL,NULL,'orang_tua','mingguan','app','detail',NULL,NULL,'2026-12-22 21:15:15','2026-12-22 21:15:15'),(4,'Ahmad Fauzi','dinas@inkluskill.id','$2y$12$3LAeB3SEKT7TDCeROKpKYuHTRfeJc77AWuWp7AY2xOK.49/hdQrpO','dinas','aktif',NULL,NULL,NULL,NULL,NULL,'mingguan','app','detail',NULL,'Dinas Sosial Kota Bandung','2026-12-22 21:15:15','2026-12-22 21:15:15'),(5,'Dryhus Dzacky Damingtyas.S','dzacky98ku@gmail.com','$2y$12$s9xqIqs4nhSZRX2MWz2M/e5ZzpjFCxH1y4QotiQtbcp068ESgK6Pi','dinas','aktif','0895905352141',NULL,NULL,NULL,NULL,'mingguan','app','detail','36162346346','Dinas Miaw','2026-12-22 21:19:30','2026-12-22 21:19:30'),(6,'Dryhus 2','dzacky98ku2@gmail.com','$2y$12$a5F3xCKyj6RbLDs8yAnpEuuFx8ZDlyKvHZ8XjlVDaIeJ1QQMX2QEW','dinas','aktif','0895905352141',NULL,NULL,NULL,NULL,'mingguan','app','detail','86345568365','Dinas Miaw 2','2026-12-22 21:20:37','2026-12-22 21:20:37'),(7,'Dryhus Dzacky Damingtyas.S','dzacky98kuguru@gmail.com','$2y$12$F21OtMUSmmHnbpN0KVpQ5uu.dOduI9.83OUGhn2xitAAr.fbhFKyC','guru','aktif','0895905352141',NULL,1,'Kelas X',NULL,'mingguan','app','detail',NULL,NULL,'2026-12-22 21:21:34','2026-12-22 21:21:34'),(9,'Ortu Dapuy','dzacky98kuortu@gmail.com','$2y$12$Eij4jlmHvZZ04qMld.gFFuE0j7M3iBBHCfQyTyrLyvYErQNh6dezO','orang_tua','aktif','0895905352141',NULL,NULL,NULL,'orang_tua','mingguan','app','detail',NULL,NULL,'2026-12-23 00:07:35','2026-12-23 00:07:35');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `validasi_kompetensi`
--

DROP TABLE IF EXISTS `validasi_kompetensi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `validasi_kompetensi` (
  `id_validasi` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_log` int(10) unsigned NOT NULL,
  `id_validator` int(10) unsigned NOT NULL,
  `keputusan` enum('disetujui','perlu_revisi') NOT NULL,
  `catatan_validasi` text DEFAULT NULL,
  `nilai_rubrik` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`nilai_rubrik`)),
  `tanggal_validasi` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_validasi`),
  UNIQUE KEY `uq_validasi_log` (`id_log`),
  KEY `validasi_kompetensi_id_validator_foreign` (`id_validator`),
  CONSTRAINT `validasi_kompetensi_id_log_foreign` FOREIGN KEY (`id_log`) REFERENCES `log_aktivitas` (`id_log`) ON DELETE CASCADE,
  CONSTRAINT `validasi_kompetensi_id_validator_foreign` FOREIGN KEY (`id_validator`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `validasi_kompetensi`
--

LOCK TABLES `validasi_kompetensi` WRITE;
/*!40000 ALTER TABLE `validasi_kompetensi` DISABLE KEYS */;
INSERT INTO `validasi_kompetensi` VALUES (1,1,1,'disetujui','Kompetensi dasar menjahit terpenuhi','{\"ketelitian\":3,\"kerapian\":3,\"kecepatan\":2}','2026-12-12 04:15:16'),(2,2,1,'disetujui','Level mahir terkonfirmasi','{\"ketelitian\":4,\"kerapian\":4,\"kecepatan\":3}','2026-12-15 04:15:16'),(3,4,1,'disetujui','Sari menunjukkan kemampuan baik','{\"ketelitian\":3,\"kerapian\":4,\"kecepatan\":3}','2026-12-18 04:15:16'),(4,5,2,'disetujui','Teknik dasar sablon dikuasai','{\"ketelitian\":3,\"kerapian\":3,\"kecepatan\":2}','2026-12-21 04:15:16'),(6,7,7,'disetujui',NULL,NULL,'2026-12-23 06:48:14'),(7,8,7,'disetujui',NULL,NULL,'2026-12-23 08:19:30'),(8,3,1,'disetujui','Tervalidasi otomatis saat input log aktivitas',NULL,'2026-12-23 04:15:15'),(9,9,7,'disetujui','Tervalidasi otomatis saat input log aktivitas',NULL,'2026-12-24 07:22:29'),(12,12,7,'disetujui','Tervalidasi otomatis saat input log aktivitas',NULL,'2026-12-25 06:26:51');
/*!40000 ALTER TABLE `validasi_kompetensi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'inkluskill'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-28 11:23:23
