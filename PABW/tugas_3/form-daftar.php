
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Pendaftaran Siswa Baru | SMK Coding</title>
</head>

<body>

    <header>
        <h3>Formulir Pendaftaran Siswa Baru</h3>
    </header>

    <form action="proses-pendaftaran-2.php" method="POST">

        <fieldset>
            <legend>Data Calon Siswa</legend>

            <p>
                <label for="nama">Nama Lengkap:</label>
                <input type="text" id="nama" name="nama"
                    placeholder="Masukkan nama lengkap" required>
            </p>

            <p>
                <label for="alamat">Alamat:</label>
                <textarea id="alamat" name="alamat"
                    placeholder="Masukkan alamat lengkap" required></textarea>
            </p>

            <p>
                <label>Jenis Kelamin:</label>

                <label>
                    <input type="radio" name="jenis_kelamin"
                        value="laki-laki" required>
                    Laki-laki
                </label>

                <label>
                    <input type="radio" name="jenis_kelamin"
                        value="perempuan">
                    Perempuan
                </label>
            </p>

            <p>
                <label for="agama">Agama:</label>
                <select name="agama" id="agama" required>
                    <option value="">Pilih Agama</option>
                    <option value="Islam">Islam</option>
                    <option value="Kristen">Kristen</option>
                    <option value="Katolik">Katolik</option>
                    <option value="Hindu">Hindu</option>
                    <option value="Buddha">Buddha</option>
                    <option value="Konghucu">Konghucu</option>
                </select>
            </p>

            <p>
                <label for="sekolah_asal">Sekolah Asal:</label>
                <input type="text" id="sekolah_asal"
                    name="sekolah_asal"
                    placeholder="Nama sekolah asal" required>
            </p>

            <p>
                <input type="submit" value="Daftar" name="daftar">
            </p>

        </fieldset>

    </form>

</body>
</html>
