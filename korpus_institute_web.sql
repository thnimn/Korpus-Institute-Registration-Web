--
-- PostgreSQL database dump
--

\restrict xY9XlJ382lcxPczmeHkMKx8k3ukDq22M5ChYFIwV0o8ChManpmxxhCepWXizchd

-- Dumped from database version 18.6
-- Dumped by pg_dump version 18.6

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

--
-- Name: public; Type: SCHEMA; Schema: -; Owner: postgres
--

-- *not* creating schema, since initdb creates it


ALTER SCHEMA public OWNER TO postgres;

--
-- Name: SCHEMA public; Type: COMMENT; Schema: -; Owner: postgres
--

COMMENT ON SCHEMA public IS '';


SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: panitia; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.panitia (
    panitia_id integer NOT NULL,
    nama_panitia character varying(100) NOT NULL,
    nim character varying(11) NOT NULL,
    email character varying(100) NOT NULL,
    username character varying(50),
    password character varying(255)
);


ALTER TABLE public.panitia OWNER TO postgres;

--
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
-- Name: panitia_panitia_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.panitia_panitia_id_seq OWNED BY public.panitia.panitia_id;


--
-- Name: pembayaran; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pembayaran (
    pembayaran_id integer NOT NULL,
    pendaftaran_id integer NOT NULL,
    panitia_id integer,
    jumlah_bayar numeric(10,2) NOT NULL,
    status_pembayaran character varying(20) NOT NULL,
    tanggal_bayar date,
    CONSTRAINT pembayaran_jumlah_bayar_check CHECK ((jumlah_bayar = 15000.00)),
    CONSTRAINT pembayaran_status_pembayaran_check CHECK (((status_pembayaran)::text = ANY ((ARRAY['Lunas'::character varying, 'Belum Lunas'::character varying, 'Menunggu Verifikasi'::character varying])::text[])))
);


ALTER TABLE public.pembayaran OWNER TO postgres;

--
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
-- Name: pembayaran_pembayaran_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pembayaran_pembayaran_id_seq OWNED BY public.pembayaran.pembayaran_id;


--
-- Name: pendaftaran; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.pendaftaran (
    pendaftaran_id integer NOT NULL,
    peserta_id integer NOT NULL,
    panitia_id integer,
    tanggal_daftar date NOT NULL,
    pilihan_divisi character varying(50) NOT NULL,
    status_pendaftaran character varying(30) NOT NULL,
    CONSTRAINT pendaftaran_pilihan_divisi_check CHECK (((pilihan_divisi)::text = ANY ((ARRAY['Reporter'::character varying, 'Marcomm'::character varying, 'Ilustrator'::character varying, 'Fotografer'::character varying, 'Layouter'::character varying])::text[]))),
    CONSTRAINT pendaftaran_status_pendaftaran_check CHECK (((status_pendaftaran)::text = ANY ((ARRAY['Terdaftar'::character varying, 'Dibatalkan'::character varying])::text[])))
);


ALTER TABLE public.pendaftaran OWNER TO postgres;

--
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
-- Name: pendaftaran_pendaftaran_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.pendaftaran_pendaftaran_id_seq OWNED BY public.pendaftaran.pendaftaran_id;


--
-- Name: peserta; Type: TABLE; Schema: public; Owner: postgres
--

CREATE TABLE public.peserta (
    peserta_id integer NOT NULL,
    nama_peserta character varying(100) NOT NULL,
    nim character varying(11) NOT NULL,
    email character varying(100) NOT NULL,
    no_hp character varying(20) NOT NULL,
    username character varying(50),
    password character varying(255)
);


ALTER TABLE public.peserta OWNER TO postgres;

--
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
-- Name: peserta_peserta_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: postgres
--

ALTER SEQUENCE public.peserta_peserta_id_seq OWNED BY public.peserta.peserta_id;


--
-- Name: panitia panitia_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitia ALTER COLUMN panitia_id SET DEFAULT nextval('public.panitia_panitia_id_seq'::regclass);


--
-- Name: pembayaran pembayaran_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran ALTER COLUMN pembayaran_id SET DEFAULT nextval('public.pembayaran_pembayaran_id_seq'::regclass);


--
-- Name: pendaftaran pendaftaran_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran ALTER COLUMN pendaftaran_id SET DEFAULT nextval('public.pendaftaran_pendaftaran_id_seq'::regclass);


--
-- Name: peserta peserta_id; Type: DEFAULT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.peserta ALTER COLUMN peserta_id SET DEFAULT nextval('public.peserta_peserta_id_seq'::regclass);


--
-- Data for Name: panitia; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.panitia (panitia_id, nama_panitia, nim, email, username, password) FROM stdin;
1	Fachri Althaf Azizi	M0403251033	fachri.azizi@apps.ipb.ac.id	Fachri_admin	M0403251033f
2	Nayla Khairunnisa Ramadani	M0403251083	nayla.ramadani@apps.ipb.ac.id	Nayla_admin	M0403251083n
3	Fathan Athallah Ramadhan	M0403251172	fathan.ramadhan@apps.ipb.ac.id	Fathan_admin	M0403251172f
\.


--
-- Data for Name: pembayaran; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pembayaran (pembayaran_id, pendaftaran_id, panitia_id, jumlah_bayar, status_pembayaran, tanggal_bayar) FROM stdin;
2	2	1	15000.00	Lunas	2026-12-06
4	4	2	15000.00	Lunas	2026-09-04
1	1	1	15000.00	Lunas	2026-12-20
7	7	\N	15000.00	Belum Lunas	\N
9	9	\N	15000.00	Belum Lunas	\N
\.


--
-- Data for Name: pendaftaran; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.pendaftaran (pendaftaran_id, peserta_id, panitia_id, tanggal_daftar, pilihan_divisi, status_pendaftaran) FROM stdin;
1	1	\N	2026-12-19	Reporter	Terdaftar
2	2	1	2026-12-01	Fotografer	Terdaftar
4	4	2	2026-12-01	Fotografer	Terdaftar
7	8	\N	2026-12-20	Marcomm	Terdaftar
9	11	\N	2026-12-20	Reporter	Terdaftar
\.


--
-- Data for Name: peserta; Type: TABLE DATA; Schema: public; Owner: postgres
--

COPY public.peserta (peserta_id, nama_peserta, nim, email, no_hp, username, password) FROM stdin;
1	Fathan	M0403251234	fthn@gmail.com	08321654987	Fathan	M0403251234f
2	Hasan	C5278369	hasanfoto@jimel.com	0876368762378	Hasan	C5278369h
4	Eko Saputra	M0403251012	eko.saputra@apps.ipb.ac.id	087811223344	Eko	M0403251012e
5	Rina Wijaya	M0403251099	rina@apps.ipb.ac.id	081233445566	Rina	M0403251099r
8	Somebody	M0403251112	sb@gmail.com	0867567456476	Somebody	M0403251112s
11	Athallah	M0403251155	ath@gmail.com	087856342425	Athallah	M0403251155a
\.


--
-- Name: panitia_panitia_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.panitia_panitia_id_seq', 3, true);


--
-- Name: pembayaran_pembayaran_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pembayaran_pembayaran_id_seq', 9, true);


--
-- Name: pendaftaran_pendaftaran_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.pendaftaran_pendaftaran_id_seq', 9, true);


--
-- Name: peserta_peserta_id_seq; Type: SEQUENCE SET; Schema: public; Owner: postgres
--

SELECT pg_catalog.setval('public.peserta_peserta_id_seq', 11, true);


--
-- Name: panitia panitia_email_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitia
    ADD CONSTRAINT panitia_email_key UNIQUE (email);


--
-- Name: panitia panitia_nim_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitia
    ADD CONSTRAINT panitia_nim_key UNIQUE (nim);


--
-- Name: panitia panitia_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitia
    ADD CONSTRAINT panitia_pkey PRIMARY KEY (panitia_id);


--
-- Name: panitia panitia_username_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.panitia
    ADD CONSTRAINT panitia_username_key UNIQUE (username);


--
-- Name: pembayaran pembayaran_pendaftaran_id_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_pendaftaran_id_key UNIQUE (pendaftaran_id);


--
-- Name: pembayaran pembayaran_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_pkey PRIMARY KEY (pembayaran_id);


--
-- Name: pendaftaran pendaftaran_peserta_id_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran
    ADD CONSTRAINT pendaftaran_peserta_id_key UNIQUE (peserta_id);


--
-- Name: pendaftaran pendaftaran_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran
    ADD CONSTRAINT pendaftaran_pkey PRIMARY KEY (pendaftaran_id);


--
-- Name: peserta peserta_email_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.peserta
    ADD CONSTRAINT peserta_email_key UNIQUE (email);


--
-- Name: peserta peserta_nim_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.peserta
    ADD CONSTRAINT peserta_nim_key UNIQUE (nim);


--
-- Name: peserta peserta_pkey; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.peserta
    ADD CONSTRAINT peserta_pkey PRIMARY KEY (peserta_id);


--
-- Name: peserta peserta_username_key; Type: CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.peserta
    ADD CONSTRAINT peserta_username_key UNIQUE (username);


--
-- Name: pembayaran pembayaran_panitia_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_panitia_id_fkey FOREIGN KEY (panitia_id) REFERENCES public.panitia(panitia_id) ON DELETE SET NULL;


--
-- Name: pembayaran pembayaran_pendaftaran_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pembayaran
    ADD CONSTRAINT pembayaran_pendaftaran_id_fkey FOREIGN KEY (pendaftaran_id) REFERENCES public.pendaftaran(pendaftaran_id) ON DELETE CASCADE;


--
-- Name: pendaftaran pendaftaran_panitia_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran
    ADD CONSTRAINT pendaftaran_panitia_id_fkey FOREIGN KEY (panitia_id) REFERENCES public.panitia(panitia_id) ON DELETE SET NULL;


--
-- Name: pendaftaran pendaftaran_peserta_id_fkey; Type: FK CONSTRAINT; Schema: public; Owner: postgres
--

ALTER TABLE ONLY public.pendaftaran
    ADD CONSTRAINT pendaftaran_peserta_id_fkey FOREIGN KEY (peserta_id) REFERENCES public.peserta(peserta_id) ON DELETE CASCADE;


--
-- Name: SCHEMA public; Type: ACL; Schema: -; Owner: postgres
--

REVOKE USAGE ON SCHEMA public FROM PUBLIC;


--
-- PostgreSQL database dump complete
--

\unrestrict xY9XlJ382lcxPczmeHkMKx8k3ukDq22M5ChYFIwV0o8ChManpmxxhCepWXizchd

