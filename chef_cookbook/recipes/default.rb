#
# Cookbook:: woocommerce.anypayinc.com
# Recipe:: default
#
# Copyright:: 2019, Anypay Inc, All Rights Reserved.

include_recipe 'docker_compose::installation'

# Provision Compose file
cookbook_file '/etc/docker-compose_anypaymugs.yml' do
  source 'docker-compose_anypaymugs.yml'
  owner 'root'
  group 'root'
  mode 0640
  notifies :up, 'docker_compose_application[anypaymugs]', :delayed
end

# Provision Compose application
docker_compose_application 'anypaymugs' do
  action :up
  compose_files [ '/etc/docker-compose_anypaymugs.yml' ]
end

