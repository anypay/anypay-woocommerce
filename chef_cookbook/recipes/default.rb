#
# Cookbook:: woocommerce.anypayinc.com
# Recipe:: default
#
# Copyright:: 2019, Anypay Inc, All Rights Reserved.


docker_image 'wordpress' do
  tag 'latest'
  action :pull
end

docker_image 'mysql' do
  tag '5.7'
  action :pull
end

docker_container 'woocommerceanypayglobal_db_1' do
  repo 'mysql'
  tag '5.7'
  restart_policy 'always'
  env [
    "MYSQL_ROOT_PASSWORD=#{data_bag_item('anypay', 'anypaymugs')['MYSQL_ROOT_PASSWORD']}",
    "MYSQL_DATABASE=#{data_bag_item('anypay', 'anypaymugs')['MYSQL_DATABASE']}",
    "MYSQL_USER=#{data_bag_item('anypay', 'anypaymugs')['MYSQL_USER']}",
    "MYSQL_PASSWORD=#{data_bag_item('anypay', 'anypaymugs')['MYSQL_PASSWORD']}"
  ]
  port "3306:3306"
  volumes [
    "/var/anypaymugs/mysql:/var/lib/mysql:rw"
  ]
end

docker_container 'woocommerceanypayglobal_wordpress_1' do
  repo 'wordpress'
  tag 'latest'
  restart_policy 'always'
  env [
    "WORDPRESS_DB_HOST=#{data_bag_item('anypay', 'anypaymugs')['WORDPRESS_DB_HOST']}",
    "WORDPRESS_DB_USER=#{data_bag_item('anypay', 'anypaymugs')['WORDPRESS_DB_USER']}",
    "WORDPRESS_DB_PASSWORD=#{data_bag_item('anypay', 'anypaymugs')['WORDPRESS_DB_PASSWORD']}",
    "WORDPRESS_DB_NAME=#{data_bag_item('anypay', 'anypaymugs')['WORDPRESS_DB_NAME']}"
  ]
  volumes [
    "/opt/woocommerce.anypay.global/wordpress-html:/var/www/html"
  ]
  port "8080:80"
end

