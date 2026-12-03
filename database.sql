--
-- PostgreSQL database dump
--

\restrict ANhi6S5mANiu5CRSySAlNT0JxlKNfLbWLH3gZLmM4rsPTs1fmiBdzZmKVE9DJkx

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

-- Started on 2026-12-01 13:52:53

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- TOC entry 222 (class 1259 OID 17356)
-- Name: acara; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.acara (
    acara_id integer NOT NULL,
    nama_acara character varying(100) NOT NULL,
    tahun integer NOT NULL,
    tanggal date NOT NULL
);


ALTER TABLE public.acara OWNER TO postgres;

--
-- TOC entry 221 (class 1259 OID 17355)
-- Name: acara_acara_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.acara_acara_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.acara_acara_id_seq OWNER TO postgres;

--
-- TOC entry 5108 (class 0 OID 0)
-- Dependencies: 221
-- Name: acara_acara_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.acara_acara_id_seq OWNED BY public.acara.acara_id;


--
-- TOC entry 241 (class 1259 OID 17549)
-- Name: divisi; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.divisi (
    divisi_id integer NOT NULL,
    nama_divisi character varying(20) NOT NULL
);


ALTER TABLE public.divisi OWNER TO postgres;

--
-- TOC entry 240 (class 1259 OID 17548)
-- Name: divisi_divisi_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.divisi_divisi_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.divisi_divisi_id_seq OWNER TO postgres;

--
-- TOC entry 5109 (class 0 OID 0)
-- Dependencies: 240
-- Name: divisi_divisi_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.divisi_divisi_id_seq OWNED BY public.divisi.divisi_id;


--
-- TOC entry 237 (class 1259 OID 17514)
-- Name: kelompok; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.kelompok (
    kelompok_id integer NOT NULL,
    acara_id integer NOT NULL,
    nama_kelompok character varying(10) NOT NULL,
    jumlah_anggota integer NOT NULL,
    CONSTRAINT kelompok_jumlah_anggota_check CHECK ((jumlah_anggota >= 5))
);


ALTER TABLE public.kelompok OWNER TO postgres;

--
-- TOC entry 236 (class 1259 OID 17513)
-- Name: kelompok_kelompok_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.kelompok_kelompok_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.kelompok_kelompok_id_seq OWNER TO postgres;

--
-- TOC entry 5110 (class 0 OID 0)
-- Dependencies: 236
-- Name: kelompok_kelompok_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.kelompok_kelompok_id_seq OWNED BY public.kelompok.kelompok_id;


--
-- TOC entry 232 (class 1259 OID 17455)
-- Name: nilai; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.nilai (
    nilai_id integer NOT NULL,
    peserta_id integer NOT NULL,
    panitia_id integer NOT NULL,
    tahap_seleksi character varying(30) NOT NULL,
    nilai numeric(5,2) NOT NULL,
    CONSTRAINT nilai_nilai_check CHECK (((nilai >= (0)::numeric) AND (nilai <= (100)::numeric))),
    CONSTRAINT nilai_tahap_seleksi_check CHECK (((tahap_seleksi)::text = ANY ((ARRAY['Seleksi Berkas'::character varying, 'Seleksi Pertama'::character varying, 'Seleksi Kedua'::character varying])::text[])))
);


ALTER TABLE public.nilai OWNER TO postgres;

--
-- TOC entry 231 (class 1259 OID 17454)
-- Name: nilai_nilai_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.nilai_nilai_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.nilai_nilai_id_seq OWNER TO postgres;

--
-- TOC entry 5111 (class 0 OID 0)
-- Dependencies: 231
-- Name: nilai_nilai_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.nilai_nilai_id_seq OWNED BY public.nilai.nilai_id;


--
-- TOC entry 230 (class 1259 OID 17433)
-- Name: panitia; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.panitia (
    panitia_id integer NOT NULL,
    acara_id integer NOT NULL,
    nama character varying(100) NOT NULL,
    nim character varying(11) NOT NULL,
    email character varying(100) NOT NULL
);


ALTER TABLE public.panitia OWNER TO postgres;

--
-- TOC entry 229 (class 1259 OID 17432)
-- Name: panitia_panitia_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.panitia_panitia_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.panitia_panitia_id_seq OWNER TO postgres;

--
-- TOC entry 5112 (class 0 OID 0)
-- Dependencies: 229
-- Name: panitia_panitia_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.panitia_panitia_id_seq OWNED BY public.panitia.panitia_id;


--
-- TOC entry 233 (class 1259 OID 17478)
-- Name: panitiaacara; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.panitiaacara (
    panitia_id integer NOT NULL,
    posisi_acara character varying(50) NOT NULL
);


ALTER TABLE public.panitiaacara OWNER TO postgres;

--
-- TOC entry 234 (class 1259 OID 17490)
-- Name: panitiahrd; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.panitiahrd (
    panitia_id integer NOT NULL,
    posisi_hrd character varying(50) NOT NULL
);


ALTER TABLE public.panitiahrd OWNER TO postgres;

--
-- TOC entry 235 (class 1259 OID 17502)
-- Name: panitialogistik; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.panitialogistik (
    panitia_id integer NOT NULL,
    barang character varying(50)
);


ALTER TABLE public.panitialogistik OWNER TO postgres;

--
-- TOC entry 228 (class 1259 OID 17413)
-- Name: pembayaran; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pembayaran (
    pembayaran_id integer NOT NULL,
    pendaftaran_id integer NOT NULL,
    jumlah_bayar numeric(10,2) NOT NULL,
    status_pembayaran character varying(20) NOT NULL,
    tanggal_bayar date,
    CONSTRAINT pembayaran_jumlah_bayar_check CHECK ((jumlah_bayar = 15000.00)),
    CONSTRAINT pembayaran_status_pembayaran_check CHECK (((status_pembayaran)::text = ANY ((ARRAY['Lunas'::character varying, 'Belum lunas'::character varying])::text[])))
);


ALTER TABLE public.pembayaran OWNER TO postgres;

--
-- TOC entry 227 (class 1259 OID 17412)
-- Name: pembayaran_pembayaran_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pembayaran_pembayaran_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pembayaran_pembayaran_id_seq OWNER TO postgres;

--
-- TOC entry 5113 (class 0 OID 0)
-- Dependencies: 227
-- Name: pembayaran_pembayaran_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pembayaran_pembayaran_id_seq OWNED BY public.pembayaran.pembayaran_id;


--
-- TOC entry 224 (class 1259 OID 17378)
-- Name: pendaftaran; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pendaftaran (
    pendaftaran_id integer NOT NULL,
    peserta_id integer NOT NULL,
    divisi_id integer NOT NULL
);


ALTER TABLE public.pendaftaran OWNER TO postgres;

--
-- TOC entry 223 (class 1259 OID 17377)
-- Name: pendaftaran_pendaftaran_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.pendaftaran_pendaftaran_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.pendaftaran_pendaftaran_id_seq OWNER TO postgres;

--
-- TOC entry 5114 (class 0 OID 0)
-- Dependencies: 223
-- Name: pendaftaran_pendaftaran_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pendaftaran_pendaftaran_id_seq OWNED BY public.pendaftaran.pendaftaran_id;


--
-- TOC entry 220 (class 1259 OID 17341)
-- Name: peserta; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.peserta (
    peserta_id integer NOT NULL,
    nama_peserta character varying(100) NOT NULL,
    nim character varying(11) NOT NULL,
    email character varying(100) NOT NULL,
    no_hp character varying(20)
);


ALTER TABLE public.peserta OWNER TO postgres;

--
-- TOC entry 219 (class 1259 OID 17340)
-- Name: peserta_peserta_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.peserta_peserta_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.peserta_peserta_id_seq OWNER TO postgres;

--
-- TOC entry 5115 (class 0 OID 0)
-- Dependencies: 219
-- Name: peserta_peserta_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.peserta_peserta_id_seq OWNED BY public.peserta.peserta_id;


--
-- TOC entry 226 (class 1259 OID 17398)
-- Name: portofolio; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.portofolio (
    portofolio_id integer NOT NULL,
    peserta_id integer NOT NULL,
    link_portofolio character varying(200) NOT NULL
);


ALTER TABLE public.portofolio OWNER TO postgres;

--
-- TOC entry 225 (class 1259 OID 17397)
-- Name: portofolio_portofolio_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.portofolio_portofolio_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.portofolio_portofolio_id_seq OWNER TO postgres;

--
-- TOC entry 5116 (class 0 OID 0)
-- Dependencies: 225
-- Name: portofolio_portofolio_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.portofolio_portofolio_id_seq OWNED BY public.portofolio.portofolio_id;


--
-- TOC entry 239 (class 1259 OID 17531)
-- Name: tabloid_mini; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.tabloid_mini (
    tabloid_id integer NOT NULL,
    kelompok_id integer NOT NULL,
    judul_tabloid character varying(100) NOT NULL,
    nilai_tabloid numeric(5,2),
    CONSTRAINT tabloid_mini_nilai_tabloid_check CHECK (((nilai_tabloid >= (0)::numeric) AND (nilai_tabloid <= (100)::numeric)))
);


ALTER TABLE public.tabloid_mini OWNER TO postgres;

--
-- TOC entry 238 (class 1259 OID 17530)
-- Name: tabloid_mini_tabloid_id_seq; Type: SEQUENCE; Schema: public; Owner: postgres
--

CREATE SEQUENCE public.tabloid_mini_tabloid_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


ALTER SEQUENCE public.tabloid_mini_tabloid_id_seq OWNER TO postgres;

--
-- TOC entry 5117 (class 0 OID 0)
-- Dependencies: 238
-- Name: tabloid_mini_tabloid_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.tabloid_mini_tabloid_id_seq OWNED BY public.tabloid_mini.tabloid_id;


--
-- TOC entry 4867 (class 2604 OID 17359)
-- Name: acara acara_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.acara ALTER COLUMN acara_id SET DEFAULT nextval('public.acara_acara_id_seq'::regclass);


--
-- TOC entry 4875 (class 2604 OID 17552)
-- Name: divisi divisi_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.divisi ALTER COLUMN divisi_id SET DEFAULT nextval('public.divisi_divisi_id_seq'::regclass);


--
-- TOC entry 4873 (class 2604 OID 17517)
-- Name: kelompok kelompok_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelompok ALTER COLUMN kelompok_id SET DEFAULT nextval('public.kelompok_kelompok_id_seq'::regclass);


--
-- TOC entry 4872 (class 2604 OID 17458)
-- Name: nilai nilai_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nilai ALTER COLUMN nilai_id SET DEFAULT nextval('public.nilai_nilai_id_seq'::regclass);


--
-- TOC entry 4871 (class 2604 OID 17436)
-- Name: panitia panitia_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitia ALTER COLUMN panitia_id SET DEFAULT nextval('public.panitia_panitia_id_seq'::regclass);


--
-- TOC entry 4870 (class 2604 OID 17416)
-- Name: pembayaran pembayaran_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran ALTER COLUMN pembayaran_id SET DEFAULT nextval('public.pembayaran_pembayaran_id_seq'::regclass);


--
-- TOC entry 4868 (class 2604 OID 17381)
-- Name: pendaftaran pendaftaran_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran ALTER COLUMN pendaftaran_id SET DEFAULT nextval('public.pendaftaran_pendaftaran_id_seq'::regclass);


--
-- TOC entry 4866 (class 2604 OID 17344)
-- Name: peserta peserta_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.peserta ALTER COLUMN peserta_id SET DEFAULT nextval('public.peserta_peserta_id_seq'::regclass);


--
-- TOC entry 4869 (class 2604 OID 17401)
-- Name: portofolio portofolio_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.portofolio ALTER COLUMN portofolio_id SET DEFAULT nextval('public.portofolio_portofolio_id_seq'::regclass);


--
-- TOC entry 4874 (class 2604 OID 17534)
-- Name: tabloid_mini tabloid_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tabloid_mini ALTER COLUMN tabloid_id SET DEFAULT nextval('public.tabloid_mini_tabloid_id_seq'::regclass);


--
-- TOC entry 5083 (class 0 OID 17356)
-- Dependencies: 222
-- Data for Name: acara; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.acara (acara_id, nama_acara, tahun, tanggal) FROM stdin;
1	Korpus Institute 2026	2026	2026-10-15
\.


--
-- TOC entry 5102 (class 0 OID 17549)
-- Dependencies: 241
-- Data for Name: divisi; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.divisi (divisi_id, nama_divisi) FROM stdin;
1	Repoter
2	Marcomm
3	Ilustrator
4	Fotografer
5	Layouter
\.


--
-- TOC entry 5098 (class 0 OID 17514)
-- Dependencies: 237
-- Data for Name: kelompok; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.kelompok (kelompok_id, acara_id, nama_kelompok, jumlah_anggota) FROM stdin;
1	1	Kelompok 1	18
2	1	Kelompok 2	19
\.


--
-- TOC entry 5093 (class 0 OID 17455)
-- Dependencies: 232
-- Data for Name: nilai; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.nilai (nilai_id, peserta_id, panitia_id, tahap_seleksi, nilai) FROM stdin;
1	1	1	Seleksi Berkas	88.50
2	1	2	Seleksi Pertama	90.00
3	2	1	Seleksi Berkas	85.00
4	3	2	Seleksi Berkas	92.75
5	5	3	Seleksi Kedua	89.25
\.


--
-- TOC entry 5091 (class 0 OID 17433)
-- Dependencies: 230
-- Data for Name: panitia; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.panitia (panitia_id, acara_id, nama, nim, email) FROM stdin;
1	1	Fachri Althaf Azizi	M0403251033	fachri.azizi@apps.ipb.ac.id
2	1	Nayla Khairunnisa Ramadani	M0403251083	nayla.ramadani@apps.ipb.ac.id
3	1	Fathan Athallah Ramadhan	M0403251172	fathan.ramadhan@apps.ipb.ac.id
\.


--
-- TOC entry 5094 (class 0 OID 17478)
-- Dependencies: 233
-- Data for Name: panitiaacara; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.panitiaacara (panitia_id, posisi_acara) FROM stdin;
1	Ketua Divisi Acara
\.


--
-- TOC entry 5095 (class 0 OID 17490)
-- Dependencies: 234
-- Data for Name: panitiahrd; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.panitiahrd (panitia_id, posisi_hrd) FROM stdin;
2	Staff HRD
\.


--
-- TOC entry 5096 (class 0 OID 17502)
-- Dependencies: 235
-- Data for Name: panitialogistik; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.panitialogistik (panitia_id, barang) FROM stdin;
3	Sound System & Proyektor
\.


--
-- TOC entry 5089 (class 0 OID 17413)
-- Dependencies: 228
-- Data for Name: pembayaran; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pembayaran (pembayaran_id, pendaftaran_id, jumlah_bayar, status_pembayaran, tanggal_bayar) FROM stdin;
1	1	15000.00	Lunas	2026-09-01
2	2	15000.00	Lunas	2026-09-02
3	3	15000.00	Lunas	2026-09-03
5	5	15000.00	Lunas	2026-09-04
7	7	15000.00	Lunas	2026-11-25
4	4	15000.00	Lunas	2026-11-25
9	9	15000.00	Lunas	2026-11-28
8	8	15000.00	Lunas	2026-12-01
\.


--
-- TOC entry 5085 (class 0 OID 17378)
-- Dependencies: 224
-- Data for Name: pendaftaran; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pendaftaran (pendaftaran_id, peserta_id, divisi_id) FROM stdin;
1	1	1
2	2	2
3	3	3
4	4	5
5	5	4
7	7	1
8	10	4
9	11	4
\.


--
-- TOC entry 5081 (class 0 OID 17341)
-- Dependencies: 220
-- Data for Name: peserta; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.peserta (peserta_id, nama_peserta, nim, email, no_hp) FROM stdin;
1	Andi Pratama	M0403251001	andi.pratama@apps.ipb.ac.id	081234567890
2	Budi Santoso	M0403251002	budi.santoso@apps.ipb.ac.id	081298765432
3	Citra Lestari	M0403251003	citra.lestari@apps.ipb.ac.id	085612345678
4	Dewi Anggraini	M0403251004	dewi.anggraini@apps.ipb.ac.id	\N
5	Eko Saputra	M0403251012	eko.saputra@apps.ipb.ac.id	087811223344
7	Fathan Athallah Ramadhan	M0403261172	thn@apps.ipb.ac.id	087667643333
10	Athena Lovelyta Jasmine	M0403271005	athen@gmail.com	08623547647
11	Emirsyah Ahmad Akmal	M0403251045	ymir@apps.ipb.ac.id	0862345832648
\.


--
-- TOC entry 5087 (class 0 OID 17398)
-- Dependencies: 226
-- Data for Name: portofolio; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.portofolio (portofolio_id, peserta_id, link_portofolio) FROM stdin;
1	1	https://drive.google.com/portofolio-andi
2	2	https://behance.net/budisantoso
3	3	https://flickr.com/photos/citralestari
4	4	https://medium.com/@dewianggraini
5	5	https://linkedin.com/in/ekosaputra
\.


--
-- TOC entry 5100 (class 0 OID 17531)
-- Dependencies: 239
-- Data for Name: tabloid_mini; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.tabloid_mini (tabloid_id, kelompok_id, judul_tabloid, nilai_tabloid) FROM stdin;
1	1	Jejak Inovasi Mahasiswa IPB 2026	91.50
2	2	Suara Kampus di Era Digital	\N
\.


--
-- TOC entry 5118 (class 0 OID 0)
-- Dependencies: 221
-- Name: acara_acara_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.acara_acara_id_seq', 1, true);


--
-- TOC entry 5119 (class 0 OID 0)
-- Dependencies: 240
-- Name: divisi_divisi_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.divisi_divisi_id_seq', 5, true);


--
-- TOC entry 5120 (class 0 OID 0)
-- Dependencies: 236
-- Name: kelompok_kelompok_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.kelompok_kelompok_id_seq', 2, true);


--
-- TOC entry 5121 (class 0 OID 0)
-- Dependencies: 231
-- Name: nilai_nilai_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.nilai_nilai_id_seq', 5, true);


--
-- TOC entry 5122 (class 0 OID 0)
-- Dependencies: 229
-- Name: panitia_panitia_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.panitia_panitia_id_seq', 3, true);


--
-- TOC entry 5123 (class 0 OID 0)
-- Dependencies: 227
-- Name: pembayaran_pembayaran_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pembayaran_pembayaran_id_seq', 9, true);


--
-- TOC entry 5124 (class 0 OID 0)
-- Dependencies: 223
-- Name: pendaftaran_pendaftaran_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pendaftaran_pendaftaran_id_seq', 9, true);


--
-- TOC entry 5125 (class 0 OID 0)
-- Dependencies: 219
-- Name: peserta_peserta_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.peserta_peserta_id_seq', 11, true);


--
-- TOC entry 5126 (class 0 OID 0)
-- Dependencies: 225
-- Name: portofolio_portofolio_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.portofolio_portofolio_id_seq', 5, true);


--
-- TOC entry 5127 (class 0 OID 0)
-- Dependencies: 238
-- Name: tabloid_mini_tabloid_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.tabloid_mini_tabloid_id_seq', 2, true);


--
-- TOC entry 4889 (class 2606 OID 17365)
-- Name: acara acara_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.acara
    ADD CONSTRAINT acara_pkey PRIMARY KEY (acara_id);


--
-- TOC entry 4919 (class 2606 OID 17558)
-- Name: divisi divisi_nama_divisi_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.divisi
    ADD CONSTRAINT divisi_nama_divisi_key UNIQUE (nama_divisi);


--
-- TOC entry 4921 (class 2606 OID 17556)
-- Name: divisi divisi_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.divisi
    ADD CONSTRAINT divisi_pkey PRIMARY KEY (divisi_id);


--
-- TOC entry 4913 (class 2606 OID 17524)
-- Name: kelompok kelompok_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelompok
    ADD CONSTRAINT kelompok_pkey PRIMARY KEY (kelompok_id);


--
-- TOC entry 4905 (class 2606 OID 17467)
-- Name: nilai nilai_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nilai
    ADD CONSTRAINT nilai_pkey PRIMARY KEY (nilai_id);


--
-- TOC entry 4899 (class 2606 OID 17447)
-- Name: panitia panitia_email_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitia
    ADD CONSTRAINT panitia_email_key UNIQUE (email);


--
-- TOC entry 4901 (class 2606 OID 17445)
-- Name: panitia panitia_nim_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitia
    ADD CONSTRAINT panitia_nim_key UNIQUE (nim);


--
-- TOC entry 4903 (class 2606 OID 17443)
-- Name: panitia panitia_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitia
    ADD CONSTRAINT panitia_pkey PRIMARY KEY (panitia_id);


--
-- TOC entry 4907 (class 2606 OID 17484)
-- Name: panitiaacara panitiaacara_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitiaacara
    ADD CONSTRAINT panitiaacara_pkey PRIMARY KEY (panitia_id);


--
-- TOC entry 4909 (class 2606 OID 17496)
-- Name: panitiahrd panitiahrd_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitiahrd
    ADD CONSTRAINT panitiahrd_pkey PRIMARY KEY (panitia_id);


--
-- TOC entry 4911 (class 2606 OID 17507)
-- Name: panitialogistik panitialogistik_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitialogistik
    ADD CONSTRAINT panitialogistik_pkey PRIMARY KEY (panitia_id);


--
-- TOC entry 4895 (class 2606 OID 17426)
-- Name: pembayaran pembayaran_pendaftaran_id_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_pendaftaran_id_key UNIQUE (pendaftaran_id);


--
-- TOC entry 4897 (class 2606 OID 17424)
-- Name: pembayaran pembayaran_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_pkey PRIMARY KEY (pembayaran_id);


--
-- TOC entry 4891 (class 2606 OID 17386)
-- Name: pendaftaran pendaftaran_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran
    ADD CONSTRAINT pendaftaran_pkey PRIMARY KEY (pendaftaran_id);


--
-- TOC entry 4883 (class 2606 OID 17354)
-- Name: peserta peserta_email_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.peserta
    ADD CONSTRAINT peserta_email_key UNIQUE (email);


--
-- TOC entry 4885 (class 2606 OID 17352)
-- Name: peserta peserta_nim_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.peserta
    ADD CONSTRAINT peserta_nim_key UNIQUE (nim);


--
-- TOC entry 4887 (class 2606 OID 17350)
-- Name: peserta peserta_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.peserta
    ADD CONSTRAINT peserta_pkey PRIMARY KEY (peserta_id);


--
-- TOC entry 4893 (class 2606 OID 17406)
-- Name: portofolio portofolio_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.portofolio
    ADD CONSTRAINT portofolio_pkey PRIMARY KEY (portofolio_id);


--
-- TOC entry 4915 (class 2606 OID 17542)
-- Name: tabloid_mini tabloid_mini_kelompok_id_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tabloid_mini
    ADD CONSTRAINT tabloid_mini_kelompok_id_key UNIQUE (kelompok_id);


--
-- TOC entry 4917 (class 2606 OID 17540)
-- Name: tabloid_mini tabloid_mini_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tabloid_mini
    ADD CONSTRAINT tabloid_mini_pkey PRIMARY KEY (tabloid_id);


--
-- TOC entry 4931 (class 2606 OID 17525)
-- Name: kelompok kelompok_acara_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.kelompok
    ADD CONSTRAINT kelompok_acara_id_fkey FOREIGN KEY (acara_id) REFERENCES public.acara(acara_id);


--
-- TOC entry 4926 (class 2606 OID 17473)
-- Name: nilai nilai_panitia_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nilai
    ADD CONSTRAINT nilai_panitia_id_fkey FOREIGN KEY (panitia_id) REFERENCES public.panitia(panitia_id);


--
-- TOC entry 4927 (class 2606 OID 17468)
-- Name: nilai nilai_peserta_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.nilai
    ADD CONSTRAINT nilai_peserta_id_fkey FOREIGN KEY (peserta_id) REFERENCES public.peserta(peserta_id);


--
-- TOC entry 4925 (class 2606 OID 17448)
-- Name: panitia panitia_acara_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitia
    ADD CONSTRAINT panitia_acara_id_fkey FOREIGN KEY (acara_id) REFERENCES public.acara(acara_id);


--
-- TOC entry 4928 (class 2606 OID 17485)
-- Name: panitiaacara panitiaacara_panitia_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitiaacara
    ADD CONSTRAINT panitiaacara_panitia_id_fkey FOREIGN KEY (panitia_id) REFERENCES public.panitia(panitia_id);


--
-- TOC entry 4929 (class 2606 OID 17497)
-- Name: panitiahrd panitiahrd_panitia_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitiahrd
    ADD CONSTRAINT panitiahrd_panitia_id_fkey FOREIGN KEY (panitia_id) REFERENCES public.panitia(panitia_id);


--
-- TOC entry 4930 (class 2606 OID 17508)
-- Name: panitialogistik panitialogistik_panitia_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitialogistik
    ADD CONSTRAINT panitialogistik_panitia_id_fkey FOREIGN KEY (panitia_id) REFERENCES public.panitia(panitia_id);


--
-- TOC entry 4924 (class 2606 OID 17427)
-- Name: pembayaran pembayaran_pendaftaran_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_pendaftaran_id_fkey FOREIGN KEY (pendaftaran_id) REFERENCES public.pendaftaran(pendaftaran_id);


--
-- TOC entry 4922 (class 2606 OID 17387)
-- Name: pendaftaran pendaftaran_peserta_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran
    ADD CONSTRAINT pendaftaran_peserta_id_fkey FOREIGN KEY (peserta_id) REFERENCES public.peserta(peserta_id);


--
-- TOC entry 4923 (class 2606 OID 17407)
-- Name: portofolio portofolio_peserta_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.portofolio
    ADD CONSTRAINT portofolio_peserta_id_fkey FOREIGN KEY (peserta_id) REFERENCES public.peserta(peserta_id);


--
-- TOC entry 4932 (class 2606 OID 17543)
-- Name: tabloid_mini tabloid_mini_kelompok_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.tabloid_mini
    ADD CONSTRAINT tabloid_mini_kelompok_id_fkey FOREIGN KEY (kelompok_id) REFERENCES public.kelompok(kelompok_id);


--
-- Tabel users untuk autentikasi berbasis role (RBAC: admin & peserta)
--

CREATE TABLE IF NOT EXISTS public.users (
    user_id SERIAL PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL CHECK (role IN ('admin', 'peserta')),
    peserta_id INTEGER REFERENCES public.peserta(peserta_id) ON DELETE CASCADE
);

INSERT INTO public.users (username, password, role) VALUES
    ('Panitia', '$2y$12$stfxEMQ/TDfSHUOKuGF25uJdc754p2J6Q/RME/DZAW0YL3tGL19ym', 'admin'),
    ('peserta', '$2y$12$eo.CeWM2d7GMun0NjcNLs.o58ytkr8CfeAIDs1sOOoLo6MoETd6WO', 'peserta')
ON CONFLICT (username) DO NOTHING;


-- Completed on 2026-12-01 13:52:56

--
-- PostgreSQL database dump complete
--

\unrestrict ANhi6S5mANiu5CRSySAlNT0JxlKNfLbWLH3gZLmM4rsPTs1fmiBdzZmKVE9DJkx

